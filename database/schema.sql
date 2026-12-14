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



