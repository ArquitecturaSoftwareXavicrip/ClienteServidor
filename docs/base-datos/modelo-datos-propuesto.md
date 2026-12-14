# Modelo de Datos Propuesto (Diseño Preliminar PostgreSQL)

> **Estado**: Diseño preliminar para aprobación en Fase 2. **No modifica `database/schema.sql` ni ejecuta migraciones.** Todas las definiciones son compatibles con PostgreSQL 14+, respetan las 4 tablas actuales y mantienen la convención de nombres en inglés (`snake_case`).

---

## 1. Principios de diseño

1. **Compatibilidad hacia atrás**: las tablas existentes (`members`, `classes`, `membership_types`, `payments`) se conservan sin renombrar ni eliminar columnas utilizadas por el código actual.
2. **Integridad declarativa en PostgreSQL**: PKs, FKs, `NOT NULL`, `UNIQUE`, `CHECK` e índices únicos parciales aplicados directamente en base de datos, además de la validación en servidor PHP.
3. **Idempotencia estricta de scripts SQL**:
   - Tablas con `CREATE TABLE IF NOT EXISTS`.
   - Columnas nuevas en tablas existentes mediante `ALTER TABLE ... ADD COLUMN IF NOT EXISTS`.
   - Índices con `CREATE INDEX IF NOT EXISTS` / `CREATE UNIQUE INDEX IF NOT EXISTS`.
   - Semillas con claves `UNIQUE` explícitas y `ON CONFLICT (...) DO NOTHING` (corrigiendo además la semilla duplicable de `classes`).
4. **Trazabilidad financiera y operativa**: evitar borrado físico en cascada de historiales críticos (ventas, accesos, asignaciones, contrataciones); preferir desactivación (`status = 'inactive'`) y `ON DELETE RESTRICT`.

---

## 2. Modificaciones propuestas sobre tablas existentes (aditivas y opcionales según ADR)

| Tabla existente | Cambio propuesto | Justificación | Dependencia / Estado |
| :--- | :--- | :--- | :--- |
| `payments` | Agregar `coverage_start_date DATE`, `coverage_end_date DATE` y `CHECK (coverage_end_date >= coverage_start_date)` (nullable temporalmente para compatibilidad o con backfill automático `payment_date + duration_days`). | Permitir validar vigencia exacta de membresía en Gestión de Accesos sin depender de cambios futuros en `membership_types.duration_days`. | **Pendiente de aprobación (ADR-004)** |
| `classes` | Agregar `instructor_id INTEGER NULL REFERENCES instructors(id) ON DELETE SET NULL` (conservando `instructor VARCHAR(100)` por compatibilidad) y restricción/clave idempotente para semilla. | Integrar Clases con el catálogo de Instructores sin romper el CRUD actual. | **Pendiente de aprobación (ADR-003)** |
| `payments` (índices) | Crear `idx_payments_member_id`, `idx_payments_membership_type_id`, `idx_payments_payment_date`. | Mejorar rendimiento de consultas de historial y verificación de accesos. | Recomendado |

---

## 3. Tablas nuevas propuestas

### 3.1. Soporte de seguridad e integración

#### `users` (Seguridad — Autenticación y RBAC)
| Columna | Tipo | Restricciones |
| :--- | :--- | :--- |
| `id` | `SERIAL` | `PRIMARY KEY` |
| `full_name` | `VARCHAR(100)` | `NOT NULL` |
| `email` | `VARCHAR(120)` | `NOT NULL UNIQUE` |
| `password_hash` | `VARCHAR(255)` | `NOT NULL` |
| `role` | `VARCHAR(20)` | `NOT NULL CHECK (role IN ('admin', 'employee', 'instructor'))` |
| `status` | `VARCHAR(20)` | `NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive'))` |
| `last_login_at` | `TIMESTAMP` | `NULL` |
| `created_at` | `TIMESTAMP` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` |
| `updated_at` | `TIMESTAMP` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` |

#### `instructors` *(Condicional a ADR-003)*
| Columna | Tipo | Restricciones |
| :--- | :--- | :--- |
| `id` | `SERIAL` | `PRIMARY KEY` |
| `user_id` | `INTEGER` | `NULL UNIQUE REFERENCES users(id) ON DELETE SET NULL` |
| `name` | `VARCHAR(100)` | `NOT NULL` |
| `email` | `VARCHAR(100)` | `NOT NULL UNIQUE` |
| `phone` | `VARCHAR(20)` | `NULL` |
| `specialization` | `VARCHAR(100)` | `NULL` |
| `hire_date` | `DATE` | `NOT NULL DEFAULT CURRENT_DATE` |
| `status` | `VARCHAR(20)` | `NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive'))` |
| `created_at` | `TIMESTAMP` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` |

---

### 3.2. Módulo 1 — Gestión de Servicios

#### `services` (Catálogo de servicios)
| Columna | Tipo | Restricciones |
| :--- | :--- | :--- |
| `id` | `SERIAL` | `PRIMARY KEY` |
| `name` | `VARCHAR(100)` | `NOT NULL UNIQUE` |
| `description` | `TEXT` | `NULL` |
| `price` | `DECIMAL(10, 2)` | `NOT NULL CHECK (price >= 0)` |
| `duration_minutes` | `INTEGER` | `NOT NULL CHECK (duration_minutes > 0)` |
| `status` | `VARCHAR(20)` | `NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive'))` |
| `created_at` | `TIMESTAMP` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` |
| `updated_at` | `TIMESTAMP` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` |

#### `member_services` (Servicios contratados por miembros — relación N:M con atributos)
| Columna | Tipo | Restricciones |
| :--- | :--- | :--- |
| `id` | `SERIAL` | `PRIMARY KEY` |
| `member_id` | `INTEGER` | `NOT NULL REFERENCES members(id) ON DELETE RESTRICT` |
| `service_id` | `INTEGER` | `NOT NULL REFERENCES services(id) ON DELETE RESTRICT` |
| `start_date` | `DATE` | `NOT NULL DEFAULT CURRENT_DATE` |
| `end_date` | `DATE` | `NULL CHECK (end_date IS NULL OR end_date >= start_date)` |
| `price_applied` | `DECIMAL(10, 2)` | `NOT NULL CHECK (price_applied >= 0)` |
| `status` | `VARCHAR(20)` | `NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'completed', 'cancelled'))` |
| `notes` | `TEXT` | `NULL` |
| `created_at` | `TIMESTAMP` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` |

---

### 3.3. Módulo 2 — Gestión de Casilleros

#### `lockers` (Catálogo de casilleros físicos)
| Columna | Tipo | Restricciones |
| :--- | :--- | :--- |
| `id` | `SERIAL` | `PRIMARY KEY` |
| `code` | `VARCHAR(20)` | `NOT NULL UNIQUE` *(ej. `L-001`)* |
| `location` | `VARCHAR(100)` | `NOT NULL` *(ej. Vestuario Hombres, Zona Norte)* |
| `size` | `VARCHAR(20)` | `NOT NULL DEFAULT 'medium' CHECK (size IN ('small', 'medium', 'large'))` |
| `status` | `VARCHAR(20)` | `NOT NULL DEFAULT 'available' CHECK (status IN ('available', 'occupied', 'maintenance'))` |
| `notes` | `TEXT` | `NULL` |
| `created_at` | `TIMESTAMP` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` |
| `updated_at` | `TIMESTAMP` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` |

#### `locker_assignments` (Asignaciones activas e historial)
| Columna | Tipo | Restricciones |
| :--- | :--- | :--- |
| `id` | `SERIAL` | `PRIMARY KEY` |
| `locker_id` | `INTEGER` | `NOT NULL REFERENCES lockers(id) ON DELETE RESTRICT` |
| `member_id` | `INTEGER` | `NOT NULL REFERENCES members(id) ON DELETE RESTRICT` |
| `assigned_at` | `TIMESTAMP` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` |
| `expected_end_date` | `DATE` | `NULL` |
| `released_at` | `TIMESTAMP` | `NULL CHECK (released_at IS NULL OR released_at >= assigned_at)` |
| `status` | `VARCHAR(20)` | `NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'released'))` |
| `notes` | `TEXT` | `NULL` |
| `created_at` | `TIMESTAMP` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` |

- **Regla crítica de unicidad parcial (PostgreSQL)**:
  - `CREATE UNIQUE INDEX IF NOT EXISTS uq_locker_active_assignment ON locker_assignments (locker_id) WHERE status = 'active';`
  - Garantiza a nivel de motor de base de datos que **ningún casillero pueda tener dos asignaciones activas simultáneas**, incluso ante solicitudes concurrentes.

---

### 3.4. Módulo 3 — Gestión de Rutinas de Ejercicios

#### `workout_routines` (Cabecera de rutina)
| Columna | Tipo | Restricciones |
| :--- | :--- | :--- |
| `id` | `SERIAL` | `PRIMARY KEY` |
| `member_id` | `INTEGER` | `NOT NULL REFERENCES members(id) ON DELETE RESTRICT` |
| `instructor_id` | `INTEGER` | `NULL REFERENCES instructors(id) ON DELETE SET NULL` *(según ADR-003)* |
| `name` | `VARCHAR(120)` | `NOT NULL` |
| `goal` | `VARCHAR(100)` | `NULL` *(ej. Hipertrofia, Resistencia, Fuerza)* |
| `level` | `VARCHAR(20)` | `NOT NULL DEFAULT 'beginner' CHECK (level IN ('beginner', 'intermediate', 'advanced'))` |
| `start_date` | `DATE` | `NOT NULL DEFAULT CURRENT_DATE` |
| `end_date` | `DATE` | `NULL CHECK (end_date IS NULL OR end_date >= start_date)` |
| `status` | `VARCHAR(20)` | `NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'finished'))` |
| `notes` | `TEXT` | `NULL` |
| `created_at` | `TIMESTAMP` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` |
| `updated_at` | `TIMESTAMP` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` |

#### `routine_exercises` (Detalle de ejercicios por día)
| Columna | Tipo | Restricciones |
| :--- | :--- | :--- |
| `id` | `SERIAL` | `PRIMARY KEY` |
| `routine_id` | `INTEGER` | `NOT NULL REFERENCES workout_routines(id) ON DELETE CASCADE` |
| `day_of_week` | `SMALLINT` | `NOT NULL CHECK (day_of_week BETWEEN 1 AND 7)` *(1=Lunes .. 7=Domingo)* |
| `exercise_name` | `VARCHAR(120)` | `NOT NULL` |
| `sets` | `INTEGER` | `NOT NULL CHECK (sets > 0)` |
| `reps` | `VARCHAR(30)` | `NOT NULL` *(permite `12`, `10-12`, `30 seg`)* |
| `rest_seconds` | `INTEGER` | `NOT NULL DEFAULT 60 CHECK (rest_seconds >= 0)` |
| `display_order` | `INTEGER` | `NOT NULL DEFAULT 1 CHECK (display_order > 0)` |
| `notes` | `TEXT` | `NULL` |

---

### 3.5. Módulo 4 — Gestión de Alimentación y Dietas Semanales

#### `diet_plans` (Cabecera del plan semanal)
| Columna | Tipo | Restricciones |
| :--- | :--- | :--- |
| `id` | `SERIAL` | `PRIMARY KEY` |
| `member_id` | `INTEGER` | `NOT NULL REFERENCES members(id) ON DELETE RESTRICT` |
| `instructor_id` | `INTEGER` | `NULL REFERENCES instructors(id) ON DELETE SET NULL` *(según ADR-003)* |
| `name` | `VARCHAR(120)` | `NOT NULL` |
| `goal` | `VARCHAR(100)` | `NULL` *(ej. Mantenimiento, Déficit calórico general — sin fines médicos)* |
| `daily_calories_target` | `INTEGER` | `NULL CHECK (daily_calories_target IS NULL OR daily_calories_target > 0)` |
| `start_date` | `DATE` | `NOT NULL DEFAULT CURRENT_DATE` |
| `end_date` | `DATE` | `NULL CHECK (end_date IS NULL OR end_date >= start_date)` |
| `status` | `VARCHAR(20)` | `NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'finished'))` |
| `notes` | `TEXT` | `NULL` |
| `created_at` | `TIMESTAMP` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` |
| `updated_at` | `TIMESTAMP` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` |

#### `diet_meals` (Comidas organizadas por día y tiempo de comida)
| Columna | Tipo | Restricciones |
| :--- | :--- | :--- |
| `id` | `SERIAL` | `PRIMARY KEY` |
| `diet_plan_id` | `INTEGER` | `NOT NULL REFERENCES diet_plans(id) ON DELETE CASCADE` |
| `day_of_week` | `SMALLINT` | `NOT NULL CHECK (day_of_week BETWEEN 1 AND 7)` *(1=Lunes .. 7=Domingo)* |
| `meal_type` | `VARCHAR(20)` | `NOT NULL CHECK (meal_type IN ('breakfast', 'mid_morning', 'lunch', 'afternoon_snack', 'dinner'))` |
| `description` | `TEXT` | `NOT NULL` |
| `calories` | `INTEGER` | `NULL CHECK (calories IS NULL OR calories >= 0)` |
| `notes` | `TEXT` | `NULL` |

- **Restricción UNIQUE compuesta**: `UNIQUE (diet_plan_id, day_of_week, meal_type)` para evitar duplicar el mismo tiempo de comida en un mismo día de un plan.

---

### 3.6. Módulo 5 — Gestión de Accesos

#### `access_logs` (Bitácora de entradas, salidas y denegaciones)
| Columna | Tipo | Restricciones |
| :--- | :--- | :--- |
| `id` | `SERIAL` | `PRIMARY KEY` |
| `member_id` | `INTEGER` | `NOT NULL REFERENCES members(id) ON DELETE RESTRICT` |
| `payment_id` | `INTEGER` | `NULL REFERENCES payments(id) ON DELETE SET NULL` *(pago que respaldó el acceso, si aplica)* |
| `registered_by_user_id` | `INTEGER` | `NULL REFERENCES users(id) ON DELETE SET NULL` |
| `entry_at` | `TIMESTAMP` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` |
| `exit_at` | `TIMESTAMP` | `NULL CHECK (exit_at IS NULL OR exit_at >= entry_at)` |
| `access_status` | `VARCHAR(20)` | `NOT NULL CHECK (access_status IN ('allowed', 'denied'))` |
| `denial_reason` | `VARCHAR(255)` | `NULL` *(obligatorio por CHECK cuando `access_status = 'denied'`)* |
| `notes` | `TEXT` | `NULL` |
| `created_at` | `TIMESTAMP` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` |

- **Restricción CHECK de coherencia**:
  - `CHECK ((access_status = 'allowed' AND denial_reason IS NULL) OR (access_status = 'denied' AND denial_reason IS NOT NULL AND exit_at IS NULL))`
  - Garantiza que un acceso denegado siempre registre motivo y nunca tenga hora de salida.

---

### 3.7. Módulo 6 — Gestión de Productos del Gimnasio

#### `products` (Catálogo e inventario)
| Columna | Tipo | Restricciones |
| :--- | :--- | :--- |
| `id` | `SERIAL` | `PRIMARY KEY` |
| `sku` | `VARCHAR(40)` | `NOT NULL UNIQUE` |
| `name` | `VARCHAR(120)` | `NOT NULL` |
| `category` | `VARCHAR(60)` | `NOT NULL` *(ej. Suplementos, Bebidas, Accesorios, Indumentaria)* |
| `description` | `TEXT` | `NULL` |
| `price` | `DECIMAL(10, 2)` | `NOT NULL CHECK (price >= 0)` |
| `stock` | `INTEGER` | `NOT NULL DEFAULT 0 CHECK (stock >= 0)` |
| `min_stock` | `INTEGER` | `NOT NULL DEFAULT 5 CHECK (min_stock >= 0)` |
| `status` | `VARCHAR(20)` | `NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive'))` |
| `created_at` | `TIMESTAMP` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` |
| `updated_at` | `TIMESTAMP` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` |

#### `product_sales` (Registro de ventas)
| Columna | Tipo | Restricciones |
| :--- | :--- | :--- |
| `id` | `SERIAL` | `PRIMARY KEY` |
| `product_id` | `INTEGER` | `NOT NULL REFERENCES products(id) ON DELETE RESTRICT` |
| `member_id` | `INTEGER` | `NULL REFERENCES members(id) ON DELETE SET NULL` *(permite venta a cliente no miembro)* |
| `sold_by_user_id` | `INTEGER` | `NULL REFERENCES users(id) ON DELETE SET NULL` |
| `quantity` | `INTEGER` | `NOT NULL CHECK (quantity > 0)` |
| `unit_price` | `DECIMAL(10, 2)` | `NOT NULL CHECK (unit_price >= 0)` |
| `total_amount` | `DECIMAL(10, 2)` | `NOT NULL CHECK (total_amount >= 0)` |
| `payment_method` | `VARCHAR(50)` | `NOT NULL DEFAULT 'cash' CHECK (payment_method IN ('cash', 'card', 'transfer'))` |
| `sale_date` | `TIMESTAMP` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` |
| `notes` | `TEXT` | `NULL` |

#### `product_stock_movements` (Kardex / auditoría de movimientos de inventario)
| Columna | Tipo | Restricciones |
| :--- | :--- | :--- |
| `id` | `SERIAL` | `PRIMARY KEY` |
| `product_id` | `INTEGER` | `NOT NULL REFERENCES products(id) ON DELETE RESTRICT` |
| `sale_id` | `INTEGER` | `NULL REFERENCES product_sales(id) ON DELETE SET NULL` |
| `user_id` | `INTEGER` | `NULL REFERENCES users(id) ON DELETE SET NULL` |
| `movement_type` | `VARCHAR(20)` | `NOT NULL CHECK (movement_type IN ('restock', 'sale', 'adjustment'))` |
| `quantity_change` | `INTEGER` | `NOT NULL CHECK (quantity_change <> 0)` *(positivo en ingreso, negativo en venta)* |
| `stock_before` | `INTEGER` | `NOT NULL CHECK (stock_before >= 0)` |
| `stock_after` | `INTEGER` | `NOT NULL CHECK (stock_after >= 0)` |
| `reason` | `VARCHAR(255)` | `NULL` |
| `created_at` | `TIMESTAMP` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` |

---

## 4. Resumen de relaciones (1:N y N:M)

- **Relaciones 1:N**:
  - `members` 1:N `payments`
  - `membership_types` 1:N `payments`
  - `members` 1:N `locker_assignments`
  - `lockers` 1:N `locker_assignments`
  - `members` 1:N `workout_routines`
  - `workout_routines` 1:N `routine_exercises`
  - `members` 1:N `diet_plans`
  - `diet_plans` 1:N `diet_meals`
  - `members` 1:N `access_logs`
  - `payments` 1:N `access_logs` (opcional)
  - `products` 1:N `product_sales`
  - `members` 1:N `product_sales` (opcional)
  - `products` 1:N `product_stock_movements`
  - `product_sales` 1:N `product_stock_movements` (opcional)
  - `instructors` 1:N `workout_routines`, `diet_plans`, `classes` *(condicional a ADR-003)*
  - `users` 1:N `access_logs`, `product_sales`, `product_stock_movements`
- **Relación N:M (resuelta con tabla intermedia con atributos)**:
  - `members` N:M `services` mediante `member_services`.

---

## 5. Índices recomendados

| Tabla | Índice propuesto | Columnas / Condición | Propósito |
| :--- | :--- | :--- | :--- |
| `payments` | `idx_payments_member_date` | `(member_id, payment_date DESC)` | Validar vigencia de membresía e historial por miembro |
| `member_services` | `idx_member_services_member_status` | `(member_id, status)` | Consultar servicios activos por miembro |
| `member_services` | `idx_member_services_service` | `(service_id)` | Reportes y verificación FK |
| `lockers` | `idx_lockers_status` | `(status)` | Filtrar disponibles / ocupados / mantenimiento |
| `locker_assignments` | `uq_locker_active_assignment` | `UNIQUE (locker_id) WHERE status = 'active'` | **Regla crítica anti-doble asignación** |
| `locker_assignments` | `idx_locker_assignments_member` | `(member_id, status)` | Consultar casillero actual e historial del miembro |
| `workout_routines` | `idx_workout_routines_member_status` | `(member_id, status)` | Rutinas activas por miembro |
| `routine_exercises` | `idx_routine_exercises_routine_day` | `(routine_id, day_of_week, display_order)` | Ordenamiento semanal de ejercicios |
| `diet_plans` | `idx_diet_plans_member_status` | `(member_id, status)` | Plan alimenticio activo por miembro |
| `diet_meals` | `idx_diet_meals_plan_day` | `(diet_plan_id, day_of_week)` | Grilla semanal de dieta |
| `access_logs` | `idx_access_logs_member_entry` | `(member_id, entry_at DESC)` | Historial de accesos por miembro y salidas abiertas |
| `access_logs` | `idx_access_logs_status_entry` | `(access_status, entry_at DESC)` | Auditoría de accesos permitidos/denegados |
| `products` | `idx_products_category_status` | `(category, status)` | Catálogo e inventario activo |
| `product_sales` | `idx_product_sales_date` | `(sale_date DESC)` | Historial de ventas |
| `product_sales` | `idx_product_sales_product_member` | `(product_id, member_id)` | Trazabilidad por producto y miembro |
| `product_stock_movements` | `idx_stock_movements_product_date` | `(product_id, created_at DESC)` | Kardex cronológico de inventario |

---

## 6. Políticas de eliminación e integridad

| Tipo de entidad | Política recomendada | Motivo |
| :--- | :--- | :--- |
| **Catálogos** (`services`, `lockers`, `products`, `users`, `instructors`, `members`) | **Desactivación lógica** (`status = 'inactive'` / `'maintenance'`) + `ON DELETE RESTRICT` en FKs hijas | Evita pérdida accidental de historial financiero, de accesos o de asignaciones. |
| **Detalles dependientes** (`routine_exercises`, `diet_meals`) | `ON DELETE CASCADE` desde su cabecera (`workout_routines`, `diet_plans`) | Un ejercicio de rutina o comida de dieta no tiene significado fuera de su cabecera. |
| **Referencias opcionales** (`instructor_id`, `member_id` en ventas, `payment_id` en accesos, `user_id` auditor) | `ON DELETE SET NULL` | Conserva el registro histórico aunque se desvincule la referencia secundaria. |
| **Registros históricos/transaccionales** (`payments`, `access_logs`, `product_sales`, `product_stock_movements`, `locker_assignments`) | **Sin eliminación física** en operación normal | Garantiza trazabilidad y auditoría. |

---

## 7. Reglas de consistencia y transacciones

1. **Asignación y liberación de casilleros**: deben ejecutarse dentro de `BEGIN ... COMMIT` (con `ROLLBACK` ante error) para sincronizar `lockers.status` (`available` <-> `occupied`) y el registro en `locker_assignments`, bloqueando previamente la fila del casillero con `SELECT ... FOR UPDATE`.
2. **Venta de productos y descuento de stock**: deben ejecutarse en una sola transacción `BEGIN ... COMMIT` con bloqueo `SELECT stock, price, status FROM products WHERE id = :id FOR UPDATE`, validando `status = 'active'` y `stock >= quantity` antes de actualizar `products.stock`, insertar `product_sales` e insertar `product_stock_movements`.
3. **Precio congelado en transacciones**: `member_services.price_applied` y `product_sales.unit_price` almacenan el precio vigente al momento de la operación, evitando que cambios futuros en el catálogo alteren montos históricos.
4. **Control de doble salida en accesos**: solo se puede registrar `exit_at` sobre un acceso con `access_status = 'allowed'` y `exit_at IS NULL`.
5. **Idempotencia**: cualquier script de migración o `schema.sql` actualizado debe poder ejecutarse múltiples veces consecutivas sobre la misma base de datos sin errores ni duplicación de filas.

---

## 8. Referencias relacionadas

- [Modelo de Datos Actual](./modelo-datos-actual.md)
- [Diagrama Entidad-Relación](./diagrama-er.md)
- [Especificaciones de los 6 Módulos](../modulos/servicios.md)
