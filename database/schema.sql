-- Script de creación de base de datos para el sistema de Gimnasio
-- Este script crea las tablas en el SERVIDOR de base de datos PostgreSQL

-- Crear base de datos (ejecutar como superusuario)
-- CREATE DATABASE gimnasio_db;
-- \c gimnasio_db;

-- Tabla de Miembros
CREATE TABLE IF NOT EXISTS members (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    registration_date DATE NOT NULL DEFAULT CURRENT_DATE,
    status VARCHAR(20) DEFAULT 'active' CHECK (status IN ('active', 'inactive', 'suspended')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de Clases
CREATE TABLE IF NOT EXISTS classes (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    instructor VARCHAR(100) NOT NULL,
    schedule_time TIME NOT NULL,
    schedule_days VARCHAR(50) NOT NULL, -- Ej: 'Lunes, Miércoles, Viernes'
    capacity INTEGER NOT NULL CHECK (capacity > 0),
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de Tipos de Membresía
CREATE TABLE IF NOT EXISTS membership_types (
    id SERIAL PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
    duration_days INTEGER NOT NULL CHECK (duration_days > 0),
    description TEXT
);

-- Tabla de Pagos
CREATE TABLE IF NOT EXISTS payments (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    membership_type_id INTEGER NOT NULL REFERENCES membership_types(id),
    amount DECIMAL(10, 2) NOT NULL CHECK (amount >= 0),
    payment_date DATE NOT NULL DEFAULT CURRENT_DATE,
    payment_method VARCHAR(50) DEFAULT 'cash' CHECK (payment_method IN ('cash', 'card', 'transfer')),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insertar datos de ejemplo para tipos de membresía
INSERT INTO membership_types (name, price, duration_days, description) VALUES
    ('Mensual', 50.00, 30, 'Membresía mensual estándar'),
    ('Trimestral', 135.00, 90, 'Membresía trimestral con descuento'),
    ('Anual', 500.00, 365, 'Membresía anual con máximo descuento')
ON CONFLICT (name) DO NOTHING;

-- Insertar datos de ejemplo
INSERT INTO members (name, email, phone, registration_date) VALUES
    ('Juan Pérez', 'juan.perez@email.com', '0987654321', '2024-01-15'),
    ('María García', 'maria.garcia@email.com', '0987654322', '2024-02-20'),
    ('Carlos López', 'carlos.lopez@email.com', '0987654323', '2024-03-10')
ON CONFLICT (email) DO NOTHING;

INSERT INTO classes (name, instructor, schedule_time, schedule_days, capacity, description) VALUES
    ('Yoga Matutino', 'Ana Martínez', '08:00:00', 'Lunes, Miércoles, Viernes', 20, 'Clase de yoga para principiantes'),
    ('CrossFit', 'Pedro Rodríguez', '18:00:00', 'Martes, Jueves, Sábado', 15, 'Entrenamiento de alta intensidad'),
    ('Pilates', 'Laura Sánchez', '10:00:00', 'Lunes, Miércoles, Viernes', 18, 'Clase de pilates para fortalecimiento')
ON CONFLICT DO NOTHING;


-- =====================================================================
-- Módulo: Gestionar alimentación - Dieta semanal
-- =====================================================================

-- Tabla de Planes de Dieta Semanal (un plan pertenece a un miembro)
CREATE TABLE IF NOT EXISTS diet_plans (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    name VARCHAR(100) NOT NULL,
    goal VARCHAR(20) NOT NULL CHECK (goal IN ('lose_weight', 'gain_muscle', 'maintenance')),
    week_start_date DATE NOT NULL CHECK (EXTRACT(ISODOW FROM week_start_date) = 1), -- Siempre un lunes
    daily_calories INTEGER NOT NULL CHECK (daily_calories > 0 AND daily_calories <= 10000),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (member_id, week_start_date) -- Un plan por miembro y semana
);

-- Tabla de Comidas del Plan (día de la semana x tipo de comida)
CREATE TABLE IF NOT EXISTS diet_meals (
    id SERIAL PRIMARY KEY,
    diet_plan_id INTEGER NOT NULL REFERENCES diet_plans(id) ON DELETE CASCADE,
    day_of_week VARCHAR(10) NOT NULL CHECK (day_of_week IN
        ('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday')),
    meal_type VARCHAR(15) NOT NULL CHECK (meal_type IN
        ('breakfast', 'mid_morning', 'lunch', 'snack', 'dinner')),
    description VARCHAR(255) NOT NULL,
    calories INTEGER NOT NULL DEFAULT 0 CHECK (calories >= 0 AND calories <= 5000),
    UNIQUE (diet_plan_id, day_of_week, meal_type) -- Una comida por casilla
);

-- Datos de ejemplo: plan para Juan Pérez (semana que inicia el lunes 2024-06-03)
INSERT INTO diet_plans (member_id, name, goal, week_start_date, daily_calories, notes)
SELECT id, 'Definición - Semana 1', 'lose_weight', '2024-06-03', 2000, 'Beber 2 litros de agua al día'
FROM members WHERE email = 'juan.perez@email.com'
ON CONFLICT (member_id, week_start_date) DO NOTHING;

INSERT INTO diet_meals (diet_plan_id, day_of_week, meal_type, description, calories)
SELECT dp.id, m.day_of_week, m.meal_type, m.description, m.calories
FROM diet_plans dp
INNER JOIN members mb ON mb.id = dp.member_id
CROSS JOIN (VALUES
    ('monday', 'breakfast', 'Avena con frutas y yogur natural', 450),
    ('monday', 'lunch', 'Pechuga de pollo a la plancha con arroz integral y ensalada', 650),
    ('monday', 'dinner', 'Pescado al horno con verduras', 500),
    ('tuesday', 'breakfast', 'Huevos revueltos con pan integral', 400),
    ('tuesday', 'mid_morning', 'Manzana y un puñado de almendras', 200),
    ('tuesday', 'lunch', 'Lentejas con verduras', 600),
    ('wednesday', 'breakfast', 'Batido de proteína con plátano', 350),
    ('wednesday', 'snack', 'Yogur griego con nueces', 250)
) AS m(day_of_week, meal_type, description, calories)
WHERE mb.email = 'juan.perez@email.com' AND dp.week_start_date = '2024-06-03'
ON CONFLICT (diet_plan_id, day_of_week, meal_type) DO NOTHING;

-- =====================================================================
-- Módulos: Servicios, Casilleros, Rutinas, Accesos y Productos
-- Las restricciones (CHECK, UNIQUE, FK) respaldan en la BD las mismas
-- reglas que valida el SERVIDOR PHP (ADR-03: el servidor es la autoridad).
-- =====================================================================

-- Servicios del gimnasio
CREATE TABLE IF NOT EXISTS gym_services (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    category VARCHAR(20) NOT NULL CHECK (category IN ('training', 'wellness', 'nutrition', 'evaluation', 'other')),
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0 AND price <= 1000),
    duration_minutes INTEGER NOT NULL CHECK (duration_minutes BETWEEN 15 AND 480),
    capacity INTEGER NOT NULL CHECK (capacity BETWEEN 1 AND 100),
    description TEXT,
    active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Casilleros (un miembro tiene como máximo un casillero)
CREATE TABLE IF NOT EXISTS lockers (
    id SERIAL PRIMARY KEY,
    number VARCHAR(10) NOT NULL UNIQUE CHECK (number ~ '^[A-Z][0-9]{1,3}$'),
    zone VARCHAR(10) NOT NULL CHECK (zone IN ('men', 'women', 'mixed')),
    size VARCHAR(10) NOT NULL CHECK (size IN ('small', 'medium', 'large')),
    status VARCHAR(15) NOT NULL DEFAULT 'available' CHECK (status IN ('available', 'occupied', 'maintenance')),
    member_id INTEGER REFERENCES members(id) ON DELETE SET NULL,
    assigned_until DATE,
    monthly_fee DECIMAL(10, 2) NOT NULL DEFAULT 0 CHECK (monthly_fee >= 0 AND monthly_fee <= 100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    -- Solo un casillero ocupado puede tener miembro o fecha de asignación
    CHECK (status = 'occupied' OR (member_id IS NULL AND assigned_until IS NULL))
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_lockers_member ON lockers (member_id) WHERE member_id IS NOT NULL;

-- Rutinas de ejercicio por miembro
CREATE TABLE IF NOT EXISTS routines (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    name VARCHAR(100) NOT NULL,
    level VARCHAR(15) NOT NULL CHECK (level IN ('beginner', 'intermediate', 'advanced')),
    goal VARCHAR(15) NOT NULL CHECK (goal IN ('strength', 'hypertrophy', 'endurance', 'weight_loss', 'mobility')),
    days_per_week INTEGER NOT NULL CHECK (days_per_week BETWEEN 1 AND 7),
    start_date DATE NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Ejercicios de cada rutina (se borran con la rutina)
CREATE TABLE IF NOT EXISTS routine_exercises (
    id SERIAL PRIMARY KEY,
    routine_id INTEGER NOT NULL REFERENCES routines(id) ON DELETE CASCADE,
    exercise VARCHAR(100) NOT NULL,
    sets INTEGER NOT NULL CHECK (sets BETWEEN 1 AND 10),
    reps INTEGER NOT NULL CHECK (reps BETWEEN 1 AND 100),
    rest_seconds INTEGER NOT NULL DEFAULT 60 CHECK (rest_seconds BETWEEN 0 AND 600)
);

-- Bitácora de accesos: la hora la pone el SERVIDOR de base de datos
CREATE TABLE IF NOT EXISTS access_logs (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    access_type VARCHAR(5) NOT NULL CHECK (access_type IN ('entry', 'exit')),
    method VARCHAR(10) NOT NULL CHECK (method IN ('card', 'qr', 'manual')),
    access_time TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    notes VARCHAR(255)
);
CREATE INDEX IF NOT EXISTS ix_access_member_time ON access_logs (member_id, access_time DESC);

-- Productos del gimnasio
CREATE TABLE IF NOT EXISTS products (
    id SERIAL PRIMARY KEY,
    sku VARCHAR(20) NOT NULL UNIQUE CHECK (sku ~ '^[A-Z]{3}-[0-9]{3}$'),
    name VARCHAR(100) NOT NULL,
    category VARCHAR(15) NOT NULL CHECK (category IN ('supplement', 'drink', 'apparel', 'accessory', 'equipment')),
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0 AND price <= 5000),
    stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
    min_stock INTEGER NOT NULL DEFAULT 5 CHECK (min_stock >= 0),
    active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Datos de ejemplo
INSERT INTO gym_services (name, category, price, duration_minutes, capacity, description) VALUES
    ('Entrenamiento personal', 'training', 25.00, 60, 1, 'Sesión individual con entrenador'),
    ('Evaluación física', 'evaluation', 15.00, 45, 1, 'Medidas, peso y porcentaje de grasa'),
    ('Masaje deportivo', 'wellness', 30.00, 50, 1, 'Recuperación muscular')
ON CONFLICT (name) DO NOTHING;

INSERT INTO lockers (number, zone, size, status, member_id, assigned_until, monthly_fee)
SELECT 'A1', 'men', 'medium', 'occupied', id, DATE '2027-06-30', 10.00 FROM members WHERE email = 'juan.perez@email.com'
ON CONFLICT (number) DO NOTHING;
INSERT INTO lockers (number, zone, size, status, monthly_fee) VALUES
    ('A2', 'men', 'small', 'available', 8.00),
    ('B1', 'women', 'large', 'available', 12.00),
    ('B2', 'women', 'medium', 'maintenance', 10.00)
ON CONFLICT (number) DO NOTHING;

INSERT INTO routines (member_id, name, level, goal, days_per_week, start_date, notes)
SELECT id, 'Fuerza base', 'beginner', 'strength', 3, DATE '2026-12-14', 'Rutina de cuerpo completo'
FROM members WHERE email = 'maria.garcia@email.com'
  AND NOT EXISTS (SELECT 1 FROM routines WHERE name = 'Fuerza base');
INSERT INTO routine_exercises (routine_id, exercise, sets, reps, rest_seconds)
SELECT r.id, e.exercise, e.sets, e.reps, e.rest
FROM routines r
CROSS JOIN (VALUES ('Sentadilla', 4, 10, 90), ('Press de banca', 4, 8, 90), ('Remo con barra', 3, 12, 60)) AS e(exercise, sets, reps, rest)
WHERE r.name = 'Fuerza base' AND NOT EXISTS (SELECT 1 FROM routine_exercises x WHERE x.routine_id = r.id);

INSERT INTO products (sku, name, category, price, stock, min_stock) VALUES
    ('SUP-001', 'Proteína whey 2 lb', 'supplement', 35.00, 12, 5),
    ('DRK-001', 'Bebida isotónica 500 ml', 'drink', 1.50, 3, 10),
    ('ACC-001', 'Guantes de entrenamiento', 'accessory', 12.00, 0, 2)
ON CONFLICT (sku) DO NOTHING;
