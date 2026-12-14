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

-- ============================================================================
-- Módulo: Gestión de Rutinas de Ejercicios (SERVIDOR - PostgreSQL)
-- ============================================================================

-- Tabla de Rutinas de Ejercicios
CREATE TABLE IF NOT EXISTS routines (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NULL REFERENCES members(id) ON DELETE SET NULL,
    name VARCHAR(100) NOT NULL,
    goal VARCHAR(50) NOT NULL CHECK (
        goal IN ('Fuerza', 'Hipertrofia', 'Pérdida de peso', 'Resistencia', 'Flexibilidad', 'General')
    ),
    difficulty VARCHAR(20) NOT NULL CHECK (
        difficulty IN ('Principiante', 'Intermedio', 'Avanzado')
    ),
    duration_minutes INTEGER NOT NULL CHECK (duration_minutes BETWEEN 1 AND 300),
    frequency VARCHAR(100) NOT NULL,
    description TEXT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de Ejercicios por Rutina (dependiente de routines)
CREATE TABLE IF NOT EXISTS routine_exercises (
    id SERIAL PRIMARY KEY,
    routine_id INTEGER NOT NULL REFERENCES routines(id) ON DELETE CASCADE,
    name VARCHAR(100) NOT NULL,
    muscle_group VARCHAR(50) NOT NULL CHECK (
        muscle_group IN ('Pecho', 'Espalda', 'Piernas', 'Hombros', 'Brazos', 'Core', 'Cardio', 'Cuerpo completo')
    ),
    sets INTEGER NOT NULL CHECK (sets BETWEEN 1 AND 50),
    reps VARCHAR(50) NOT NULL,
    rest_seconds INTEGER NULL CHECK (
        rest_seconds IS NULL OR (rest_seconds >= 0 AND rest_seconds <= 600)
    ),
    exercise_order INTEGER NOT NULL DEFAULT 1 CHECK (exercise_order >= 1),
    notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Índices para consultas y filtros del módulo de rutinas
CREATE INDEX IF NOT EXISTS idx_routines_member_id ON routines(member_id);
CREATE INDEX IF NOT EXISTS idx_routines_difficulty_status ON routines(difficulty, status);
CREATE INDEX IF NOT EXISTS idx_routine_exercises_routine_id ON routine_exercises(routine_id, exercise_order);

-- Datos semilla idempotentes para rutinas de ejemplo
INSERT INTO routines (member_id, name, goal, difficulty, duration_minutes, frequency, description, status)
SELECT NULL, 'Fuerza Base Cuerpo Completo', 'Fuerza', 'Principiante', 45,
       'Lunes, Miércoles, Viernes',
       'Rutina general de adaptación neuromuscular y técnica básica.',
       'active'
WHERE NOT EXISTS (
    SELECT 1 FROM routines WHERE name = 'Fuerza Base Cuerpo Completo'
);

INSERT INTO routines (member_id, name, goal, difficulty, duration_minutes, frequency, description, status)
SELECT (SELECT id FROM members WHERE email = 'juan.perez@email.com' LIMIT 1),
       'Hipertrofia Tren Superior', 'Hipertrofia', 'Intermedio', 60,
       'Martes, Jueves',
       'Plan enfocado en desarrollo muscular de pecho, espalda y hombros.',
       'active'
WHERE NOT EXISTS (
    SELECT 1 FROM routines WHERE name = 'Hipertrofia Tren Superior'
);

INSERT INTO routines (member_id, name, goal, difficulty, duration_minutes, frequency, description, status)
SELECT NULL, 'Acondicionamiento Metabólico', 'Pérdida de peso', 'Avanzado', 40,
       'Lunes, Jueves, Sábado',
       'Circuito de alta demanda cardiovascular y gasto calórico.',
       'active'
WHERE NOT EXISTS (
    SELECT 1 FROM routines WHERE name = 'Acondicionamiento Metabólico'
);

-- Datos semilla idempotentes para ejercicios de ejemplo
INSERT INTO routine_exercises (routine_id, name, muscle_group, sets, reps, rest_seconds, exercise_order, notes)
SELECT r.id, 'Sentadilla con peso corporal', 'Piernas', 3, '12-15 reps', 60, 1,
       'Mantener espalda neutra y descenso controlado.'
FROM (SELECT id FROM routines WHERE name = 'Fuerza Base Cuerpo Completo' ORDER BY id ASC LIMIT 1) r
WHERE NOT EXISTS (
    SELECT 1 FROM routine_exercises re
    WHERE re.routine_id = r.id AND re.name = 'Sentadilla con peso corporal'
);

INSERT INTO routine_exercises (routine_id, name, muscle_group, sets, reps, rest_seconds, exercise_order, notes)
SELECT r.id, 'Flexiones de pecho', 'Pecho', 3, '8-12 reps', 60, 2,
       'Apoyar rodillas si es necesario para conservar técnica.'
FROM (SELECT id FROM routines WHERE name = 'Fuerza Base Cuerpo Completo' ORDER BY id ASC LIMIT 1) r
WHERE NOT EXISTS (
    SELECT 1 FROM routine_exercises re
    WHERE re.routine_id = r.id AND re.name = 'Flexiones de pecho'
);

INSERT INTO routine_exercises (routine_id, name, muscle_group, sets, reps, rest_seconds, exercise_order, notes)
SELECT r.id, 'Plancha abdominal', 'Core', 3, '30 seg', 45, 3,
       'Alinear hombros, cadera y tobillos sin arquear zona lumbar.'
FROM (SELECT id FROM routines WHERE name = 'Fuerza Base Cuerpo Completo' ORDER BY id ASC LIMIT 1) r
WHERE NOT EXISTS (
    SELECT 1 FROM routine_exercises re
    WHERE re.routine_id = r.id AND re.name = 'Plancha abdominal'
);

INSERT INTO routine_exercises (routine_id, name, muscle_group, sets, reps, rest_seconds, exercise_order, notes)
SELECT r.id, 'Press de banca con barra', 'Pecho', 4, '8-10 reps', 90, 1,
       'Controlar fase excéntrica de 2 segundos.'
FROM (SELECT id FROM routines WHERE name = 'Hipertrofia Tren Superior' ORDER BY id ASC LIMIT 1) r
WHERE NOT EXISTS (
    SELECT 1 FROM routine_exercises re
    WHERE re.routine_id = r.id AND re.name = 'Press de banca con barra'
);

INSERT INTO routine_exercises (routine_id, name, muscle_group, sets, reps, rest_seconds, exercise_order, notes)
SELECT r.id, 'Remo con mancuerna', 'Espalda', 4, '10-12 reps', 75, 2,
       'Evitar rotación excesiva del torso.'
FROM (SELECT id FROM routines WHERE name = 'Hipertrofia Tren Superior' ORDER BY id ASC LIMIT 1) r
WHERE NOT EXISTS (
    SELECT 1 FROM routine_exercises re
    WHERE re.routine_id = r.id AND re.name = 'Remo con mancuerna'
);

INSERT INTO routine_exercises (routine_id, name, muscle_group, sets, reps, rest_seconds, exercise_order, notes)
SELECT r.id, 'Press militar con mancuernas', 'Hombros', 3, '10 reps', 75, 3,
       'Activar abdomen para proteger zona lumbar.'
FROM (SELECT id FROM routines WHERE name = 'Hipertrofia Tren Superior' ORDER BY id ASC LIMIT 1) r
WHERE NOT EXISTS (
    SELECT 1 FROM routine_exercises re
    WHERE re.routine_id = r.id AND re.name = 'Press militar con mancuernas'
);

INSERT INTO routine_exercises (routine_id, name, muscle_group, sets, reps, rest_seconds, exercise_order, notes)
SELECT r.id, 'Burpees', 'Cuerpo completo', 4, '15 reps', 45, 1,
       'Mantener ritmo constante durante todo el bloque.'
FROM (SELECT id FROM routines WHERE name = 'Acondicionamiento Metabólico' ORDER BY id ASC LIMIT 1) r
WHERE NOT EXISTS (
    SELECT 1 FROM routine_exercises re
    WHERE re.routine_id = r.id AND re.name = 'Burpees'
);

INSERT INTO routine_exercises (routine_id, name, muscle_group, sets, reps, rest_seconds, exercise_order, notes)
SELECT r.id, 'Kettlebell Swing', 'Piernas', 4, '20 reps', 45, 2,
       'Impulsar desde la bisagra de cadera, no con los brazos.'
FROM (SELECT id FROM routines WHERE name = 'Acondicionamiento Metabólico' ORDER BY id ASC LIMIT 1) r
WHERE NOT EXISTS (
    SELECT 1 FROM routine_exercises re
    WHERE re.routine_id = r.id AND re.name = 'Kettlebell Swing'
);

INSERT INTO routine_exercises (routine_id, name, muscle_group, sets, reps, rest_seconds, exercise_order, notes)
SELECT r.id, 'Salto de cuerda', 'Cardio', 4, '60 seg', 30, 3,
       'Aterrizar suave sobre metatarso.'
FROM (SELECT id FROM routines WHERE name = 'Acondicionamiento Metabólico' ORDER BY id ASC LIMIT 1) r
WHERE NOT EXISTS (
    SELECT 1 FROM routine_exercises re
    WHERE re.routine_id = r.id AND re.name = 'Salto de cuerda'
);

-- ============================================================
-- Módulo Gestionar Accesos (005-access-management)
-- Tablas: roles, users + índices + datos semilla idempotentes
-- ============================================================

CREATE TABLE IF NOT EXISTS roles (
    id SERIAL PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    description TEXT,
    permissions TEXT NOT NULL DEFAULT '',
    status VARCHAR(20) NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE UNIQUE INDEX IF NOT EXISTS idx_roles_name_lower
    ON roles (LOWER(name));

CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    role_id INTEGER NOT NULL REFERENCES roles(id) ON DELETE RESTRICT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'active',
    last_login_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE UNIQUE INDEX IF NOT EXISTS idx_users_email_lower
    ON users (LOWER(email));

CREATE INDEX IF NOT EXISTS idx_users_role_status
    ON users (role_id, status);

-- Datos semilla idempotentes: Roles iniciales
INSERT INTO roles (name, description, permissions, status)
SELECT 'Administrador',
       'Acceso total a todos los módulos administrativos y operativos del gimnasio.',
       '*',
       'active'
WHERE NOT EXISTS (
    SELECT 1 FROM roles WHERE LOWER(name) = LOWER('Administrador')
);

INSERT INTO roles (name, description, permissions, status)
SELECT 'Entrenador',
       'Gestión operativa de miembros y rutinas de ejercicios.',
       'member,routine',
       'active'
WHERE NOT EXISTS (
    SELECT 1 FROM roles WHERE LOWER(name) = LOWER('Entrenador')
);

INSERT INTO roles (name, description, permissions, status)
SELECT 'Recepcionista',
       'Atención en recepción: miembros, clases, pagos y servicios.',
       'member,class,payment,service',
       'active'
WHERE NOT EXISTS (
    SELECT 1 FROM roles WHERE LOWER(name) = LOWER('Recepcionista')
);

-- Datos semilla idempotentes: Usuarios iniciales (contraseñas con bcrypt PHP 8.1)
INSERT INTO users (role_id, name, email, password_hash, status)
SELECT r.id,
       'Administrador Principal',
       'admin@gimnasio.local',
       '$2y$10$DwJPVnwPb0jlcLYVbFCa1.T3mWyaNJLxuG93tk52W2I5AG5ng8Mti',
       'active'
FROM (SELECT id FROM roles WHERE LOWER(name) = LOWER('Administrador') ORDER BY id ASC LIMIT 1) r
WHERE NOT EXISTS (
    SELECT 1 FROM users WHERE LOWER(email) = LOWER('admin@gimnasio.local')
);

INSERT INTO users (role_id, name, email, password_hash, status)
SELECT r.id,
       'Carlos Mendoza',
       'entrenador@gimnasio.local',
       '$2y$10$7f0VzwC5jF7CBRchKkAXbObluYSsX.ade./i4bd4wwixRL5EmTyYq',
       'active'
FROM (SELECT id FROM roles WHERE LOWER(name) = LOWER('Entrenador') ORDER BY id ASC LIMIT 1) r
WHERE NOT EXISTS (
    SELECT 1 FROM users WHERE LOWER(email) = LOWER('entrenador@gimnasio.local')
);

INSERT INTO users (role_id, name, email, password_hash, status)
SELECT r.id,
       'Laura Gómez',
       'recepcion@gimnasio.local',
       '$2y$10$OlFGlN9KHhyBlaU4fLLNIe2BnALMfHvjhY3PEUik6t1elmyW5h6e.',
       'active'
FROM (SELECT id FROM roles WHERE LOWER(name) = LOWER('Recepcionista') ORDER BY id ASC LIMIT 1) r
WHERE NOT EXISTS (
    SELECT 1 FROM users WHERE LOWER(email) = LOWER('recepcion@gimnasio.local')
);

-- ============================================================================
-- Módulo: Gestión de Servicios del Gimnasio (SERVIDOR - PostgreSQL)
-- ============================================================================

-- Tabla de Servicios del Gimnasio
CREATE TABLE IF NOT EXISTS services (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(60) NOT NULL CHECK (
        category IN (
            'Entrenamiento Personal',
            'Nutrición',
            'Fisioterapia',
            'Bienestar y Spa',
            'Evaluación Física',
            'Otros'
        )
    ),
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0 AND price <= 10000),
    duration_minutes INTEGER NOT NULL CHECK (duration_minutes BETWEEN 5 AND 480),
    specialist VARCHAR(100) NULL,
    description TEXT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'available' CHECK (status IN ('available', 'unavailable')),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de Contrataciones / Solicitudes de Servicios por Miembros
CREATE TABLE IF NOT EXISTS service_requests (
    id SERIAL PRIMARY KEY,
    service_id INTEGER NOT NULL REFERENCES services(id) ON DELETE RESTRICT,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    service_date DATE NOT NULL DEFAULT CURRENT_DATE,
    agreed_amount DECIMAL(10, 2) NOT NULL CHECK (agreed_amount >= 0 AND agreed_amount <= 10000),
    status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (
        status IN ('pending', 'confirmed', 'completed', 'cancelled')
    ),
    notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Índices para unicidad, filtros y relaciones
CREATE UNIQUE INDEX IF NOT EXISTS idx_services_name_lower ON services (LOWER(name));
CREATE INDEX IF NOT EXISTS idx_services_category_status ON services (category, status);
CREATE INDEX IF NOT EXISTS idx_service_requests_service_id ON service_requests (service_id, service_date DESC);
CREATE INDEX IF NOT EXISTS idx_service_requests_member_id ON service_requests (member_id);

-- Datos semilla idempotentes para catálogo de servicios
INSERT INTO services (name, category, price, duration_minutes, specialist, description, status)
SELECT 'Evaluación Física Inicial', 'Evaluación Física', 25.00, 45, 'Lic. Sofía Méndez',
       'Valoración antropométrica, composición corporal y pruebas de movilidad inicial.', 'available'
WHERE NOT EXISTS (
    SELECT 1 FROM services WHERE LOWER(name) = LOWER('Evaluación Física Inicial')
);

INSERT INTO services (name, category, price, duration_minutes, specialist, description, status)
SELECT 'Sesión de Entrenamiento Personal', 'Entrenamiento Personal', 35.00, 60, 'Carlos Vega',
       'Sesión individualizada 1 a 1 con seguimiento técnico y ajuste de cargas.', 'available'
WHERE NOT EXISTS (
    SELECT 1 FROM services WHERE LOWER(name) = LOWER('Sesión de Entrenamiento Personal')
);

INSERT INTO services (name, category, price, duration_minutes, specialist, description, status)
SELECT 'Asesoría Nutricional Deportiva', 'Nutrición', 40.00, 50, 'Dra. Elena Torres',
       'Plan alimenticio personalizado acorde a objetivos de fuerza o pérdida de grasa.', 'available'
WHERE NOT EXISTS (
    SELECT 1 FROM services WHERE LOWER(name) = LOWER('Asesoría Nutricional Deportiva')
);

INSERT INTO services (name, category, price, duration_minutes, specialist, description, status)
SELECT 'Masaje de Descarga Muscular', 'Bienestar y Spa', 45.00, 45, 'Ana Ruiz',
       'Terapia manual focalizada para recuperación post-entrenamiento.', 'unavailable'
WHERE NOT EXISTS (
    SELECT 1 FROM services WHERE LOWER(name) = LOWER('Masaje de Descarga Muscular')
);

-- Datos semilla idempotentes para contrataciones de ejemplo
INSERT INTO service_requests (service_id, member_id, service_date, agreed_amount, status, notes)
SELECT s.id, m.id, '2026-12-01', 25.00, 'completed',
       'Evaluación completada; plan inicial recomendado.'
FROM (SELECT id FROM services WHERE LOWER(name) = LOWER('Evaluación Física Inicial') LIMIT 1) s
CROSS JOIN (SELECT id FROM members WHERE email = 'juan.perez@email.com' LIMIT 1) m
WHERE NOT EXISTS (
    SELECT 1 FROM service_requests sr WHERE sr.service_id = s.id AND sr.member_id = m.id
);

INSERT INTO service_requests (service_id, member_id, service_date, agreed_amount, status, notes)
SELECT s.id, m.id, '2026-12-10', 35.00, 'confirmed',
       'Sesión enfocada en técnica de tren superior.'
FROM (SELECT id FROM services WHERE LOWER(name) = LOWER('Sesión de Entrenamiento Personal') LIMIT 1) s
CROSS JOIN (SELECT id FROM members WHERE email = 'maria.garcia@email.com' LIMIT 1) m
WHERE NOT EXISTS (
    SELECT 1 FROM service_requests sr WHERE sr.service_id = s.id AND sr.member_id = m.id
);




-- ============================================================================
-- Módulo: Gestión de Casilleros (SERVIDOR - PostgreSQL)
-- ============================================================================

-- Tabla de Casilleros (la asignación vive en la misma fila: member_id + assigned_at)
CREATE TABLE IF NOT EXISTS lockers (
    id SERIAL PRIMARY KEY,
    locker_number VARCHAR(20) NOT NULL,
    location VARCHAR(30) NOT NULL CHECK (
        location IN ('Zona A', 'Zona B', 'Vestidor Hombres', 'Vestidor Mujeres', 'Planta Alta')
    ),
    status VARCHAR(20) NOT NULL DEFAULT 'available' CHECK (
        status IN ('available', 'occupied', 'maintenance')
    ),
    member_id INTEGER NULL REFERENCES members(id),
    assigned_at DATE NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_lockers_assignment CHECK (
        (status = 'occupied' AND member_id IS NOT NULL AND assigned_at IS NOT NULL)
        OR
        (status <> 'occupied' AND member_id IS NULL AND assigned_at IS NULL)
    )
);

-- Número único sin distinguir mayúsculas y un solo casillero por miembro
CREATE UNIQUE INDEX IF NOT EXISTS ux_lockers_number_lower ON lockers (LOWER(locker_number));
CREATE UNIQUE INDEX IF NOT EXISTS ux_lockers_member ON lockers (member_id) WHERE member_id IS NOT NULL;
CREATE INDEX IF NOT EXISTS idx_lockers_status_location ON lockers (status, location);

-- Al eliminar un miembro, sus casilleros quedan disponibles (mantiene el CHECK de coherencia)
CREATE OR REPLACE FUNCTION release_lockers_of_deleted_member() RETURNS trigger AS $$
BEGIN
    UPDATE lockers
       SET status = 'available', member_id = NULL, assigned_at = NULL
     WHERE member_id = OLD.id;
    RETURN OLD;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_release_lockers_on_member_delete ON members;
CREATE TRIGGER trg_release_lockers_on_member_delete
    BEFORE DELETE ON members
    FOR EACH ROW EXECUTE FUNCTION release_lockers_of_deleted_member();

-- Datos semilla idempotentes para casilleros de ejemplo
INSERT INTO lockers (locker_number, location, status)
SELECT v.locker_number, v.location, v.status
FROM (VALUES
    ('A-01',  'Zona A',           'available'),
    ('A-03',  'Zona A',           'maintenance'),
    ('B-01',  'Zona B',           'available'),
    ('B-02',  'Zona B',           'available'),
    ('VH-01', 'Vestidor Hombres', 'available'),
    ('VH-02', 'Vestidor Hombres', 'available'),
    ('VM-01', 'Vestidor Mujeres', 'available'),
    ('VM-02', 'Vestidor Mujeres', 'available')
) AS v(locker_number, location, status)
WHERE NOT EXISTS (
    SELECT 1 FROM lockers l WHERE LOWER(l.locker_number) = LOWER(v.locker_number)
);

-- Casillero ocupado de ejemplo (solo si existe el miembro de ejemplo y no tiene casillero)
INSERT INTO lockers (locker_number, location, status, member_id, assigned_at)
SELECT 'A-02', 'Zona A', 'occupied', m.id, CURRENT_DATE
FROM members m
WHERE m.email = 'juan.perez@email.com'
  AND NOT EXISTS (SELECT 1 FROM lockers l WHERE LOWER(l.locker_number) = 'a-02')
  AND NOT EXISTS (SELECT 1 FROM lockers l WHERE l.member_id = m.id);

-- ============================================================================
-- Módulo: Gestión de Alimentación - Dieta Semanal (SERVIDOR - PostgreSQL)
-- ============================================================================

-- Tabla de Planes de Alimentación
CREATE TABLE IF NOT EXISTS diet_plans (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NULL REFERENCES members(id) ON DELETE SET NULL,
    name VARCHAR(100) NOT NULL,
    goal VARCHAR(30) NOT NULL CHECK (
        goal IN ('Pérdida de peso', 'Ganancia muscular', 'Mantenimiento', 'Definición', 'Salud general')
    ),
    daily_calories INTEGER NOT NULL CHECK (daily_calories BETWEEN 500 AND 10000),
    description TEXT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de Comidas por Plan (una por plan, día y tipo; depende de diet_plans)
CREATE TABLE IF NOT EXISTS diet_meals (
    id SERIAL PRIMARY KEY,
    plan_id INTEGER NOT NULL REFERENCES diet_plans(id) ON DELETE CASCADE,
    day_of_week VARCHAR(10) NOT NULL CHECK (
        day_of_week IN ('Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo')
    ),
    meal_type VARCHAR(20) NOT NULL CHECK (
        meal_type IN ('Desayuno', 'Media mañana', 'Almuerzo', 'Merienda', 'Cena')
    ),
    description VARCHAR(500) NOT NULL,
    calories INTEGER NULL CHECK (calories IS NULL OR calories BETWEEN 0 AND 5000),
    notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_diet_meals_slot UNIQUE (plan_id, day_of_week, meal_type)
);

-- Índices para consultas y filtros del módulo de alimentación
CREATE INDEX IF NOT EXISTS idx_diet_plans_member_id ON diet_plans(member_id);
CREATE INDEX IF NOT EXISTS idx_diet_plans_goal_status ON diet_plans(goal, status);

-- Datos semilla idempotentes: planes de ejemplo
INSERT INTO diet_plans (member_id, name, goal, daily_calories, description, status)
SELECT NULL, 'Pérdida de Peso Base', 'Pérdida de peso', 1800,
       'Plan general con déficit moderado y alto contenido de proteína.', 'active'
WHERE NOT EXISTS (SELECT 1 FROM diet_plans WHERE name = 'Pérdida de Peso Base');

INSERT INTO diet_plans (member_id, name, goal, daily_calories, description, status)
SELECT (SELECT id FROM members WHERE email = 'juan.perez@email.com' LIMIT 1),
       'Volumen Limpio', 'Ganancia muscular', 3000,
       'Superávit calórico controlado para ganancia de masa muscular.', 'active'
WHERE NOT EXISTS (SELECT 1 FROM diet_plans WHERE name = 'Volumen Limpio');

INSERT INTO diet_plans (member_id, name, goal, daily_calories, description, status)
SELECT NULL, 'Mantenimiento Equilibrado', 'Mantenimiento', 2200,
       'Alimentación balanceada para mantener el peso actual.', 'active'
WHERE NOT EXISTS (SELECT 1 FROM diet_plans WHERE name = 'Mantenimiento Equilibrado');

-- Datos semilla idempotentes: comidas de ejemplo (la restricción única evita duplicados)
INSERT INTO diet_meals (plan_id, day_of_week, meal_type, description, calories, notes)
SELECT p.id, v.day_of_week, v.meal_type, v.description, v.calories, v.notes
FROM (VALUES
    ('Pérdida de Peso Base', 'Lunes',     'Desayuno', 'Avena con frutas y 2 huevos revueltos', 420, NULL),
    ('Pérdida de Peso Base', 'Lunes',     'Almuerzo', 'Pechuga a la plancha, arroz integral y ensalada', 620, 'Aliñar con limón y aceite de oliva.'),
    ('Pérdida de Peso Base', 'Lunes',     'Cena',     'Sopa de verduras y tortilla de claras', 380, NULL),
    ('Pérdida de Peso Base', 'Martes',    'Desayuno', 'Yogur natural con granola y fruta', 350, NULL),
    ('Pérdida de Peso Base', 'Martes',    'Almuerzo', 'Pescado al horno con papa cocida y vegetales', 580, NULL),
    ('Volumen Limpio',       'Lunes',     'Desayuno', 'Pan integral, 3 huevos, aguacate y jugo de naranja', 750, NULL),
    ('Volumen Limpio',       'Lunes',     'Media mañana', 'Batido de proteína con plátano y avena', 450, 'Tomar después del entrenamiento si es posible.'),
    ('Volumen Limpio',       'Lunes',     'Almuerzo', 'Carne magra, arroz, frijoles y ensalada', 950, NULL),
    ('Volumen Limpio',       'Lunes',     'Cena',     'Pasta integral con pollo y verduras salteadas', 800, NULL),
    ('Mantenimiento Equilibrado', 'Lunes',     'Desayuno', 'Tostadas con queso fresco, fruta y café', 400, NULL),
    ('Mantenimiento Equilibrado', 'Lunes',     'Almuerzo', 'Lentejas con arroz y ensalada mixta', 650, NULL),
    ('Mantenimiento Equilibrado', 'Miércoles', 'Cena',     'Salmón con vegetales al vapor', 550, NULL)
) AS v(plan_name, day_of_week, meal_type, description, calories, notes)
JOIN LATERAL (
    SELECT id FROM diet_plans WHERE name = v.plan_name ORDER BY id ASC LIMIT 1
) p ON TRUE
ON CONFLICT ON CONSTRAINT uq_diet_meals_slot DO NOTHING;
