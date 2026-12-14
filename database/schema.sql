-- Script de creación y actualización idempotente de base de datos — Proyecto Gym
-- Compatible con PostgreSQL 14+ (ejecutar con: psql -v ON_ERROR_STOP=1 -d gimnasio_db -f database/schema.sql)

-- ============================================================================
-- 1. Tabla de Usuarios y Roles (ADR-005: admin, employee, instructor)
-- ============================================================================
CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(120) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL CHECK (role IN ('admin', 'employee', 'instructor')),
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    last_login_at TIMESTAMP,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================================
-- 2. Tabla de Miembros (existente)
-- ============================================================================
CREATE TABLE IF NOT EXISTS members (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    registration_date DATE NOT NULL DEFAULT CURRENT_DATE,
    status VARCHAR(20) DEFAULT 'active' CHECK (status IN ('active', 'inactive', 'suspended')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================================
-- 3. Tabla de Instructores (ADR-003)
-- ============================================================================
CREATE TABLE IF NOT EXISTS instructors (
    id SERIAL PRIMARY KEY,
    user_id INTEGER UNIQUE REFERENCES users(id) ON DELETE SET NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    specialization VARCHAR(100),
    hire_date DATE NOT NULL DEFAULT CURRENT_DATE,
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================================
-- 4. Tabla de Clases (existente + relación opcional con instructors — ADR-003)
-- ============================================================================
CREATE TABLE IF NOT EXISTS classes (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    instructor VARCHAR(100) NOT NULL,
    instructor_id INTEGER REFERENCES instructors(id) ON DELETE SET NULL,
    schedule_time TIME NOT NULL,
    schedule_days VARCHAR(50) NOT NULL,
    capacity INTEGER NOT NULL CHECK (capacity > 0),
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Compatibilidad idempotente si la tabla classes ya existía sin instructor_id
ALTER TABLE classes
    ADD COLUMN IF NOT EXISTS instructor_id INTEGER REFERENCES instructors(id) ON DELETE SET NULL;

-- ============================================================================
-- 5. Tabla de Tipos de Membresía (existente)
-- ============================================================================
CREATE TABLE IF NOT EXISTS membership_types (
    id SERIAL PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
    duration_days INTEGER NOT NULL CHECK (duration_days > 0),
    description TEXT
);

-- ============================================================================
-- 6. Tabla de Pagos de Membresía (existente + cobertura — ADR-004)
--    Decisión financiera: payments es exclusiva para membresías.
-- ============================================================================
CREATE TABLE IF NOT EXISTS payments (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    membership_type_id INTEGER NOT NULL REFERENCES membership_types(id),
    amount DECIMAL(10, 2) NOT NULL CHECK (amount >= 0),
    payment_date DATE NOT NULL DEFAULT CURRENT_DATE,
    coverage_start_date DATE,
    coverage_end_date DATE,
    payment_method VARCHAR(50) DEFAULT 'cash' CHECK (payment_method IN ('cash', 'card', 'transfer')),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Compatibilidad idempotente si la tabla payments ya existía sin fechas de cobertura
ALTER TABLE payments ADD COLUMN IF NOT EXISTS coverage_start_date DATE;
ALTER TABLE payments ADD COLUMN IF NOT EXISTS coverage_end_date DATE;

-- Restricción CHECK idempotente de coherencia de fechas de cobertura
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM pg_constraint
        WHERE conname = 'chk_payments_coverage_dates'
          AND conrelid = 'payments'::regclass
    ) THEN
        ALTER TABLE payments
            ADD CONSTRAINT chk_payments_coverage_dates
            CHECK (
                (coverage_start_date IS NULL AND coverage_end_date IS NULL)
                OR (
                    coverage_start_date IS NOT NULL
                    AND coverage_end_date IS NOT NULL
                    AND coverage_end_date >= coverage_start_date
                )
            );
    END IF;
END
$$;

-- ============================================================================
-- 7. Índices explícitos de rendimiento e idempotencia
-- ============================================================================
CREATE INDEX IF NOT EXISTS idx_users_role_status ON users (role, status);
CREATE INDEX IF NOT EXISTS idx_instructors_status ON instructors (status);
CREATE INDEX IF NOT EXISTS idx_classes_instructor_id ON classes (instructor_id);
CREATE UNIQUE INDEX IF NOT EXISTS uq_classes_name_time_days ON classes (name, schedule_time, schedule_days);
CREATE INDEX IF NOT EXISTS idx_payments_member_date ON payments (member_id, payment_date DESC);
CREATE INDEX IF NOT EXISTS idx_payments_membership_type_id ON payments (membership_type_id);
CREATE INDEX IF NOT EXISTS idx_payments_member_coverage
    ON payments (member_id, coverage_end_date DESC, coverage_start_date DESC);

-- ============================================================================
-- 8. Datos iniciales idempotentes (sin credenciales en texto plano)
-- ============================================================================
INSERT INTO membership_types (name, price, duration_days, description) VALUES
    ('Mensual', 50.00, 30, 'Membresía mensual estándar'),
    ('Trimestral', 135.00, 90, 'Membresía trimestral con descuento'),
    ('Anual', 500.00, 365, 'Membresía anual con máximo descuento')
ON CONFLICT (name) DO NOTHING;

INSERT INTO members (name, email, phone, registration_date) VALUES
    ('Juan Pérez', 'juan.perez@email.com', '0987654321', '2024-01-15'),
    ('María García', 'maria.garcia@email.com', '0987654322', '2024-02-20'),
    ('Carlos López', 'carlos.lopez@email.com', '0987654323', '2024-03-10')
ON CONFLICT (email) DO NOTHING;

INSERT INTO instructors (name, email, phone, specialization, hire_date) VALUES
    ('Ana Martínez', 'ana.martinez@gimnasio.local', '0987654321', 'Yoga', '2023-01-15'),
    ('Pedro Rodríguez', 'pedro.rodriguez@gimnasio.local', '0987654322', 'CrossFit', '2023-02-20'),
    ('Laura Sánchez', 'laura.sanchez@gimnasio.local', '0987654323', 'Pilates', '2023-03-10')
ON CONFLICT (email) DO NOTHING;

INSERT INTO classes (name, instructor, instructor_id, schedule_time, schedule_days, capacity, description)
SELECT v.name, v.instructor, i.id, v.schedule_time, v.schedule_days, v.capacity, v.description
FROM (
    VALUES
        ('Yoga Matutino', 'Ana Martínez', '08:00:00'::TIME, 'Lunes, Miércoles, Viernes', 20, 'Clase de yoga para principiantes'),
        ('CrossFit', 'Pedro Rodríguez', '18:00:00'::TIME, 'Martes, Jueves, Sábado', 15, 'Entrenamiento de alta intensidad'),
        ('Pilates', 'Laura Sánchez', '10:00:00'::TIME, 'Lunes, Miércoles, Viernes', 18, 'Clase de pilates para fortalecimiento')
) AS v(name, instructor, schedule_time, schedule_days, capacity, description)
LEFT JOIN instructors i ON LOWER(TRIM(i.name)) = LOWER(TRIM(v.instructor))
ON CONFLICT (name, schedule_time, schedule_days) DO NOTHING;

-- Enlace idempotente para clases previas sin instructor_id que coincidan por nombre
UPDATE classes c
SET instructor_id = i.id
FROM instructors i
WHERE c.instructor_id IS NULL
  AND LOWER(TRIM(c.instructor)) = LOWER(TRIM(i.name));

-- ============================================================================
-- 9. Backfill idempotente de cobertura de pagos existentes (ADR-004)
--    - Solo completa registros con payment_date y duration_days > 0 válidos.
--    - Respeta continuidad cronológica ante renovaciones anticipadas por miembro.
--    - Si faltan datos, NO inventa fechas (quedan NULL para revisión manual).
-- ============================================================================
DO $$
DECLARE
    rec RECORD;
    prev_member_id INTEGER := NULL;
    prev_end_date DATE := NULL;
    calc_start DATE;
    calc_end DATE;
BEGIN
    FOR rec IN
        SELECT p.id, p.member_id, p.payment_date, p.coverage_start_date, p.coverage_end_date, mt.duration_days
        FROM payments p
        LEFT JOIN membership_types mt ON mt.id = p.membership_type_id
        ORDER BY p.member_id ASC, p.payment_date ASC, p.id ASC
    LOOP
        IF prev_member_id IS DISTINCT FROM rec.member_id THEN
            prev_member_id := rec.member_id;
            prev_end_date := NULL;
        END IF;

        IF rec.coverage_start_date IS NOT NULL AND rec.coverage_end_date IS NOT NULL THEN
            IF prev_end_date IS NULL OR rec.coverage_end_date > prev_end_date THEN
                prev_end_date := rec.coverage_end_date;
            END IF;
            CONTINUE;
        END IF;

        -- No inventar fechas si faltan datos fuente confiables
        IF rec.payment_date IS NULL OR rec.duration_days IS NULL OR rec.duration_days <= 0 THEN
            CONTINUE;
        END IF;

        IF prev_end_date IS NOT NULL AND prev_end_date >= rec.payment_date THEN
            calc_start := prev_end_date + 1;
        ELSE
            calc_start := rec.payment_date;
        END IF;

        calc_end := calc_start + (rec.duration_days - 1);

        UPDATE payments
        SET coverage_start_date = calc_start,
            coverage_end_date = calc_end
        WHERE id = rec.id;

        prev_end_date := calc_end;
    END LOOP;
END
$$;
