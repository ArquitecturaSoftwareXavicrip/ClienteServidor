-- Script de creación de base de datos para el sistema de Gimnasio
-- Este script crea las tablas en el SERVIDOR de base de datos PostgreSQL

-- Crear base de datos (ejecutar como superusuario)
-- CREATE DATABASE gimnasio_db;
-- \c gimnasio_db;

-- Extensión para impedir asignaciones con fechas cruzadas (módulo de rutinas)
CREATE EXTENSION IF NOT EXISTS btree_gist;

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


-- Módulo de Rutinas (Grupo 3): catálogo de ejercicios.
-- El catálogo se carga después con exercises_seed.sql
CREATE TABLE IF NOT EXISTS exercises (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    original_name VARCHAR(100),
    muscle VARCHAR(30) NOT NULL,
    equipment VARCHAR(30),
    instructions TEXT,
    image_1 VARCHAR(200),
    image_2 VARCHAR(200)
);
CREATE UNIQUE INDEX IF NOT EXISTS exercises_name_key ON exercises (lower(name));

-- Rutinas y su plan semanal (day: 1 = lunes ... 7 = domingo)
CREATE TABLE IF NOT EXISTS routines (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    goal VARCHAR(150) NOT NULL,
    level VARCHAR(20) NOT NULL CHECK (level IN ('principiante', 'intermedio', 'avanzado')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS routine_exercises (
    id SERIAL PRIMARY KEY,
    routine_id INTEGER NOT NULL REFERENCES routines(id) ON DELETE CASCADE,
    exercise_id INTEGER NOT NULL REFERENCES exercises(id) ON DELETE RESTRICT,
    day SMALLINT NOT NULL CHECK (day BETWEEN 1 AND 7),
    position INTEGER NOT NULL,
    sets INTEGER NOT NULL CHECK (sets BETWEEN 1 AND 20),
    reps INTEGER NOT NULL CHECK (reps BETWEEN 1 AND 200),
    rest_seconds INTEGER NOT NULL DEFAULT 60 CHECK (rest_seconds BETWEEN 0 AND 600),
    UNIQUE (routine_id, day, exercise_id)
);

-- Asignaciones de rutinas a miembros: un miembro no puede tener fechas cruzadas
CREATE TABLE IF NOT EXISTS routine_assignments (
    id SERIAL PRIMARY KEY,
    routine_id INTEGER NOT NULL REFERENCES routines(id) ON DELETE RESTRICT,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    CHECK (end_date >= start_date),
    CONSTRAINT routine_assignments_no_overlap
        EXCLUDE USING gist (member_id WITH =, daterange(start_date, end_date, '[]') WITH &&)
);

-- Entrenamientos registrados (uno por asignación y fecha) y lo hecho en cada uno
CREATE TABLE IF NOT EXISTS workouts (
    id SERIAL PRIMARY KEY,
    assignment_id INTEGER NOT NULL REFERENCES routine_assignments(id) ON DELETE CASCADE,
    workout_date DATE NOT NULL,
    UNIQUE (assignment_id, workout_date)
);

CREATE TABLE IF NOT EXISTS workout_sets (
    id SERIAL PRIMARY KEY,
    workout_id INTEGER NOT NULL REFERENCES workouts(id) ON DELETE CASCADE,
    exercise_id INTEGER NOT NULL REFERENCES exercises(id) ON DELETE RESTRICT,
    sets INTEGER NOT NULL CHECK (sets BETWEEN 1 AND 20),
    reps INTEGER NOT NULL CHECK (reps BETWEEN 1 AND 200),
    weight NUMERIC(5, 2) NOT NULL CHECK (weight BETWEEN 0 AND 500)
);


-- =====================================================================
-- Módulos nuevos: Servicios, Casilleros, Alimentación, Accesos y Productos.
-- Las reglas importantes viven en la base (SERVIDOR), no solo en PHP.
-- =====================================================================

-- Módulo Servicios: catálogo de servicios adicionales y su contratación por miembros
CREATE TABLE IF NOT EXISTS services (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
    duration_minutes INTEGER CHECK (duration_minutes BETWEEN 1 AND 600),
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Un miembro no puede tener el mismo servicio contratado dos veces en fechas cruzadas
CREATE TABLE IF NOT EXISTS member_services (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    service_id INTEGER NOT NULL REFERENCES services(id) ON DELETE RESTRICT,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CHECK (end_date >= start_date),
    CONSTRAINT member_services_no_overlap
        EXCLUDE USING gist (member_id WITH =, service_id WITH =, daterange(start_date, end_date, '[]') WITH &&)
);

INSERT INTO services (name, description, price, duration_minutes) VALUES
    ('Entrenador personal', 'Sesión individual con un entrenador', 15.00, 60),
    ('Nutricionista', 'Consulta y control de peso', 20.00, 45),
    ('Fisioterapia', 'Sesión de recuperación muscular', 25.00, 50),
    ('Sauna', 'Acceso al área de sauna', 5.00, 30)
ON CONFLICT (name) DO NOTHING;

-- Módulo Casilleros: casilleros y su alquiler. Un casillero tiene a lo sumo un alquiler
-- activo y un miembro a lo sumo un casillero activo (índices únicos parciales).
CREATE TABLE IF NOT EXISTS lockers (
    id SERIAL PRIMARY KEY,
    code VARCHAR(10) NOT NULL UNIQUE,
    zone VARCHAR(20) NOT NULL CHECK (zone IN ('hombres', 'mujeres', 'general')),
    size VARCHAR(20) NOT NULL CHECK (size IN ('pequeño', 'mediano', 'grande')),
    monthly_price DECIMAL(10, 2) NOT NULL CHECK (monthly_price >= 0),
    under_maintenance BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS locker_rentals (
    id SERIAL PRIMARY KEY,
    locker_id INTEGER NOT NULL REFERENCES lockers(id) ON DELETE RESTRICT,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    released_at DATE,
    CHECK (end_date >= start_date),
    CHECK (released_at IS NULL OR released_at >= start_date)
);
CREATE UNIQUE INDEX IF NOT EXISTS locker_rentals_one_active_locker ON locker_rentals (locker_id) WHERE released_at IS NULL;
CREATE UNIQUE INDEX IF NOT EXISTS locker_rentals_one_active_member ON locker_rentals (member_id) WHERE released_at IS NULL;

INSERT INTO lockers (code, zone, size, monthly_price) VALUES
    ('H-01', 'hombres', 'pequeño', 5.00), ('H-02', 'hombres', 'grande', 8.00),
    ('M-01', 'mujeres', 'pequeño', 5.00), ('M-02', 'mujeres', 'grande', 8.00),
    ('G-01', 'general', 'mediano', 6.00)
ON CONFLICT (code) DO NOTHING;

-- Módulo Alimentación: dietas con su plan semanal (day: 1 = lunes ... 7 = domingo,
-- una comida de cada tipo por día) y su asignación a miembros sin fechas cruzadas
CREATE TABLE IF NOT EXISTS diets (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    goal VARCHAR(150) NOT NULL,
    daily_calories INTEGER NOT NULL CHECK (daily_calories BETWEEN 800 AND 6000),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS diet_meals (
    id SERIAL PRIMARY KEY,
    diet_id INTEGER NOT NULL REFERENCES diets(id) ON DELETE CASCADE,
    day SMALLINT NOT NULL CHECK (day BETWEEN 1 AND 7),
    meal VARCHAR(20) NOT NULL CHECK (meal IN ('desayuno', 'media_manana', 'almuerzo', 'merienda', 'cena')),
    description VARCHAR(300) NOT NULL,
    calories INTEGER CHECK (calories BETWEEN 0 AND 3000),
    UNIQUE (diet_id, day, meal)
);

CREATE TABLE IF NOT EXISTS diet_assignments (
    id SERIAL PRIMARY KEY,
    diet_id INTEGER NOT NULL REFERENCES diets(id) ON DELETE RESTRICT,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    CHECK (end_date >= start_date),
    CONSTRAINT diet_assignments_no_overlap
        EXCLUDE USING gist (member_id WITH =, daterange(start_date, end_date, '[]') WITH &&)
);

-- Módulo Accesos: usuarios del sistema, su rol y la bitácora de inicios de sesión.
-- Roles: admin (todo), recepcion (miembros, clases, pagos, servicios, casilleros, productos),
-- entrenador (rutinas, ejercicios, entrenamientos, alimentación). Los permisos se validan en el SERVIDOR.
CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL CHECK (role IN ('admin', 'recepcion', 'entrenador')),
    active BOOLEAN NOT NULL DEFAULT TRUE,
    must_change_password BOOLEAN NOT NULL DEFAULT FALSE,
    token_version INTEGER NOT NULL DEFAULT 1, -- al subirlo se invalidan los tokens ya emitidos
    last_login_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE UNIQUE INDEX IF NOT EXISTS users_username_key ON users (lower(username));

-- Cada intento de inicio de sesión (correcto, fallido o bloqueado)
CREATE TABLE IF NOT EXISTS access_logs (
    id SERIAL PRIMARY KEY,
    user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    username VARCHAR(50) NOT NULL,
    success BOOLEAN NOT NULL,
    reason VARCHAR(100),
    ip VARCHAR(45),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS access_logs_username_time ON access_logs (lower(username), created_at);

-- Administrador inicial: usuario "admin", contraseña "Admin2026!".
-- El sistema obliga a cambiarla en el primer inicio de sesión.
INSERT INTO users (username, full_name, password_hash, role, must_change_password)
SELECT 'admin', 'Administrador', '$2y$10$LAkt8SA9r02EAVU3CKUqO.jsE.Lt.oNHckMNGfJlSMRJm4u8vBn1G', 'admin', TRUE
WHERE NOT EXISTS (SELECT 1 FROM users);

-- Módulo Productos: inventario y ventas. El stock nunca queda negativo.
CREATE TABLE IF NOT EXISTS products (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    category VARCHAR(20) NOT NULL CHECK (category IN ('suplementos', 'bebidas', 'snacks', 'accesorios', 'ropa')),
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
    stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
    min_stock INTEGER NOT NULL DEFAULT 5 CHECK (min_stock >= 0),
    description TEXT,
    active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS product_sales (
    id SERIAL PRIMARY KEY,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE RESTRICT,
    member_id INTEGER REFERENCES members(id) ON DELETE SET NULL,
    quantity INTEGER NOT NULL CHECK (quantity BETWEEN 1 AND 1000),
    unit_price DECIMAL(10, 2) NOT NULL CHECK (unit_price >= 0),
    sold_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO products (name, category, price, stock, min_stock, description) VALUES
    ('Proteína whey 2 lb', 'suplementos', 35.00, 10, 3, 'Proteína de suero sabor vainilla'),
    ('Agua 600 ml', 'bebidas', 0.75, 48, 12, NULL),
    ('Bebida isotónica', 'bebidas', 1.50, 24, 6, NULL),
    ('Barra de proteína', 'snacks', 2.50, 30, 10, NULL),
    ('Guantes de entrenamiento', 'accesorios', 12.00, 4, 5, 'Talla M')
ON CONFLICT (name) DO NOTHING;
