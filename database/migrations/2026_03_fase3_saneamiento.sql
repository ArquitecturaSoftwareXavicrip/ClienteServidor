-- Migración idempotente Fase 3: Saneamiento, Seguridad, Instructores (ADR-003) y Vigencia (ADR-004)
-- Ejecutar con: psql -v ON_ERROR_STOP=1 -d gimnasio_db -f database/migrations/2026_03_fase3_saneamiento.sql

BEGIN;

-- 1. Tabla de usuarios y roles (ADR-005)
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

-- 2. Tabla de instructores (ADR-003)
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

-- 3. Relación de classes con instructors (ADR-003) conservando columna legacy instructor
ALTER TABLE classes
    ADD COLUMN IF NOT EXISTS instructor_id INTEGER REFERENCES instructors(id) ON DELETE SET NULL;

-- 4. Fechas de cobertura en payments (ADR-004)
ALTER TABLE payments ADD COLUMN IF NOT EXISTS coverage_start_date DATE;
ALTER TABLE payments ADD COLUMN IF NOT EXISTS coverage_end_date DATE;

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

-- 5. Índices explícitos
CREATE INDEX IF NOT EXISTS idx_users_role_status ON users (role, status);
CREATE INDEX IF NOT EXISTS idx_instructors_status ON instructors (status);
CREATE INDEX IF NOT EXISTS idx_classes_instructor_id ON classes (instructor_id);
CREATE INDEX IF NOT EXISTS idx_payments_member_date ON payments (member_id, payment_date DESC);
CREATE INDEX IF NOT EXISTS idx_payments_membership_type_id ON payments (membership_type_id);
CREATE INDEX IF NOT EXISTS idx_payments_member_coverage
    ON payments (member_id, coverage_end_date DESC, coverage_start_date DESC);

-- 6. Vincular clases existentes con instructores coincidentes por nombre
UPDATE classes c
SET instructor_id = i.id
FROM instructors i
WHERE c.instructor_id IS NULL
  AND LOWER(TRIM(c.instructor)) = LOWER(TRIM(i.name));

-- 7. Backfill idempotente de cobertura para pagos existentes (ADR-004)
--    Los registros sin payment_date o sin duration_days > 0 se dejan en NULL para revisión manual.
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

COMMIT;
