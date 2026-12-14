# Modelo de Datos Actual (Verificado en `database/schema.sql`)

> **Estado**: Documentación descriptiva del esquema real existente en `database/schema.sql` (rama `main`, commit `1adcf82`). No se modificó el archivo SQL ni la base de datos.

---

## 1. Motor y convenciones actuales

- **Motor**: PostgreSQL (documentado `>= 12`; validado en CI con `postgres:14`).
- **Base de datos por defecto**: `gimnasio_db` (`test_gimnasio_db` en CI).
- **Convenciones observadas**:
  - Nombres de tablas y columnas en **inglés**, formato `snake_case`.
  - Claves primarias autoincrementales mediante `SERIAL PRIMARY KEY`.
  - Montos en `DECIMAL(10, 2)` con `CHECK (... >= 0)`.
  - Estados representados con `VARCHAR(20)` + `CHECK (status IN (...))`.
  - Timestamps de creación con `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP`.

---

## 2. Tablas existentes

### 2.1. `members`

| Columna | Tipo PostgreSQL | Nulo | Default | Restricciones |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `SERIAL` | NO | secuencia | `PRIMARY KEY` |
| `name` | `VARCHAR(100)` | NO | — | — |
| `email` | `VARCHAR(100)` | NO | — | `UNIQUE` |
| `phone` | `VARCHAR(20)` | SÍ | `NULL` | — |
| `registration_date` | `DATE` | NO | `CURRENT_DATE` | — |
| `status` | `VARCHAR(20)` | SÍ | `'active'` | `CHECK (status IN ('active', 'inactive', 'suspended'))` |
| `created_at` | `TIMESTAMP` | SÍ | `CURRENT_TIMESTAMP` | — |

### 2.2. `classes`

| Columna | Tipo PostgreSQL | Nulo | Default | Restricciones |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `SERIAL` | NO | secuencia | `PRIMARY KEY` |
| `name` | `VARCHAR(100)` | NO | — | — |
| `instructor` | `VARCHAR(100)` | NO | — | Texto libre (sin FK) |
| `schedule_time` | `TIME` | NO | — | — |
| `schedule_days` | `VARCHAR(50)` | NO | — | — |
| `capacity` | `INTEGER` | NO | — | `CHECK (capacity > 0)` |
| `description` | `TEXT` | SÍ | `NULL` | — |
| `created_at` | `TIMESTAMP` | SÍ | `CURRENT_TIMESTAMP` | — |

### 2.3. `membership_types`

| Columna | Tipo PostgreSQL | Nulo | Default | Restricciones |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `SERIAL` | NO | secuencia | `PRIMARY KEY` |
| `name` | `VARCHAR(50)` | NO | — | `UNIQUE` |
| `price` | `DECIMAL(10, 2)` | NO | — | `CHECK (price >= 0)` |
| `duration_days` | `INTEGER` | NO | — | `CHECK (duration_days > 0)` |
| `description` | `TEXT` | SÍ | `NULL` | — |

### 2.4. `payments`

| Columna | Tipo PostgreSQL | Nulo | Default | Restricciones |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `SERIAL` | NO | secuencia | `PRIMARY KEY` |
| `member_id` | `INTEGER` | NO | — | `REFERENCES members(id) ON DELETE CASCADE` |
| `membership_type_id` | `INTEGER` | NO | — | `REFERENCES membership_types(id)` (`NO ACTION`) |
| `amount` | `DECIMAL(10, 2)` | NO | — | `CHECK (amount >= 0)` |
| `payment_date` | `DATE` | NO | `CURRENT_DATE` | — |
| `payment_method` | `VARCHAR(50)` | SÍ | `'cash'` | `CHECK (payment_method IN ('cash', 'card', 'transfer'))` |
| `notes` | `TEXT` | SÍ | `NULL` | — |
| `created_at` | `TIMESTAMP` | SÍ | `CURRENT_TIMESTAMP` | — |

---

## 3. Relaciones, índices y datos iniciales actuales

### Relaciones
- `members (1) ─── (N) payments` (`ON DELETE CASCADE`).
- `membership_types (1) ─── (N) payments` (restricción por defecto `NO ACTION`).
- `classes` no mantiene relaciones con ninguna otra tabla.

### Índices actuales
- **Índices implícitos únicamente**: PKs de las 4 tablas e índices únicos de `members.email` y `membership_types.name`.
- **No existen índices explícitos (`CREATE INDEX`)**, ni siquiera sobre las FKs `payments.member_id` y `payments.membership_type_id`.

### Datos iniciales actuales (`database/schema.sql`)
- `membership_types`: 3 filas (`Mensual`, `Trimestral`, `Anual`) con `ON CONFLICT (name) DO NOTHING` *(idempotente)*.
- `members`: 3 filas (`Juan Pérez`, `María García`, `Carlos López`) con `ON CONFLICT (email) DO NOTHING` *(idempotente)*.
- `classes`: 3 filas (`Yoga Matutino`, `CrossFit`, `Pilates`) con `ON CONFLICT DO NOTHING` *(**NO idempotente**: carece de restricción `UNIQUE`, por lo que duplica filas en cada re-ejecución)*.
- `payments`: sin datos de semilla.

---

## 4. Limitaciones detectadas frente a la ampliación

1. **Ausencia de tabla `instructors`**: existe `models/Instructor.php` consultando `instructors`, pero la tabla no está creada en `database/schema.sql`.
2. **Ausencia de fecha explícita de vencimiento en `payments`**: `payments` solo registra `payment_date`, mientras que la duración vive en `membership_types.duration_days`. Esto impacta la validación de vigencia en el Módulo 5 (Gestión de Accesos).
3. **Ausencia de tabla `users`**: no existe persistencia de credenciales ni roles para autenticación y autorización.
4. **Política `ON DELETE CASCADE` en `payments.member_id`**: eliminar físicamente un miembro borra su historial financiero; para el sistema ampliado conviene priorizar desactivación lógica (`status = 'inactive'`) y políticas `RESTRICT` en registros históricos/financieros.
5. **Falta de índices sobre FKs y columnas de búsqueda** (fechas, estados, códigos).

---

## 5. Referencias relacionadas

- [Modelo de Datos Propuesto](./modelo-datos-propuesto.md)
- [Diagrama Entidad-Relación](./diagrama-er.md)
- [Decisiones Arquitectónicas](../arquitectura/decisiones-arquitectonicas.md)
