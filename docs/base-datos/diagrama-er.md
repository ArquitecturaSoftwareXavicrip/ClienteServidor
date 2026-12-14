# Diagrama Entidad-Relación (Modelo Actual + Propuesto)

Este diagrama consolidado en Mermaid representa las **4 tablas existentes** (`members`, `classes`, `membership_types`, `payments`), las **tablas de soporte** (`users` e `instructors` sujeta a ADR-003) y las **11 tablas propuestas** para los seis módulos nuevos, manteniendo compatibilidad total con PostgreSQL.

> **Nota**: Las tablas y columnas marcadas como propuestas pertenecen al diseño de la Fase 2 y aún no están aplicadas en `database/schema.sql`.

```mermaid
erDiagram
    USERS {
        serial id PK
        varchar full_name
        varchar email UK
        varchar password_hash
        varchar role
        varchar status
        timestamp last_login_at
        timestamp created_at
    }

    INSTRUCTORS {
        serial id PK
        integer user_id FK
        varchar name
        varchar email UK
        varchar phone
        varchar specialization
        date hire_date
        varchar status
        timestamp created_at
    }

    MEMBERS {
        serial id PK
        varchar name
        varchar email UK
        varchar phone
        date registration_date
        varchar status
        timestamp created_at
    }

    CLASSES {
        serial id PK
        varchar name
        varchar instructor
        integer instructor_id FK
        time schedule_time
        varchar schedule_days
        integer capacity
        text description
        timestamp created_at
    }

    MEMBERSHIP_TYPES {
        serial id PK
        varchar name UK
        decimal price
        integer duration_days
        text description
    }

    PAYMENTS {
        serial id PK
        integer member_id FK
        integer membership_type_id FK
        decimal amount
        date payment_date
        date coverage_start_date
        date coverage_end_date
        varchar payment_method
        text notes
        timestamp created_at
    }

    SERVICES {
        serial id PK
        varchar name UK
        text description
        decimal price
        integer duration_minutes
        varchar status
        timestamp created_at
    }

    MEMBER_SERVICES {
        serial id PK
        integer member_id FK
        integer service_id FK
        date start_date
        date end_date
        decimal price_applied
        varchar status
        text notes
        timestamp created_at
    }

    LOCKERS {
        serial id PK
        varchar code UK
        varchar location
        varchar size
        varchar status
        text notes
        timestamp created_at
    }

    LOCKER_ASSIGNMENTS {
        serial id PK
        integer locker_id FK
        integer member_id FK
        timestamp assigned_at
        date expected_end_date
        timestamp released_at
        varchar status
        text notes
        timestamp created_at
    }

    WORKOUT_ROUTINES {
        serial id PK
        integer member_id FK
        integer instructor_id FK
        varchar name
        varchar goal
        varchar level
        date start_date
        date end_date
        varchar status
        text notes
        timestamp created_at
    }

    ROUTINE_EXERCISES {
        serial id PK
        integer routine_id FK
        smallint day_of_week
        varchar exercise_name
        integer sets
        varchar reps
        integer rest_seconds
        integer display_order
        text notes
    }

    DIET_PLANS {
        serial id PK
        integer member_id FK
        integer instructor_id FK
        varchar name
        varchar goal
        integer daily_calories_target
        date start_date
        date end_date
        varchar status
        text notes
        timestamp created_at
    }

    DIET_MEALS {
        serial id PK
        integer diet_plan_id FK
        smallint day_of_week
        varchar meal_type
        text description
        integer calories
        text notes
    }

    ACCESS_LOGS {
        serial id PK
        integer member_id FK
        integer payment_id FK
        integer registered_by_user_id FK
        timestamp entry_at
        timestamp exit_at
        varchar access_status
        varchar denial_reason
        text notes
        timestamp created_at
    }

    PRODUCTS {
        serial id PK
        varchar sku UK
        varchar name
        varchar category
        text description
        decimal price
        integer stock
        integer min_stock
        varchar status
        timestamp created_at
    }

    PRODUCT_SALES {
        serial id PK
        integer product_id FK
        integer member_id FK
        integer sold_by_user_id FK
        integer quantity
        decimal unit_price
        decimal total_amount
        varchar payment_method
        timestamp sale_date
        text notes
    }

    PRODUCT_STOCK_MOVEMENTS {
        serial id PK
        integer product_id FK
        integer sale_id FK
        integer user_id FK
        varchar movement_type
        integer quantity_change
        integer stock_before
        integer stock_after
        varchar reason
        timestamp created_at
    }

    USERS ||--o| INSTRUCTORS : "asocia opcionalmente"
    INSTRUCTORS ||--o{ CLASSES : "imparte (ADR-003)"
    INSTRUCTORS ||--o{ WORKOUT_ROUTINES : "supervisa (ADR-003)"
    INSTRUCTORS ||--o{ DIET_PLANS : "elabora (ADR-003)"

    MEMBERS ||--o{ PAYMENTS : "realiza"
    MEMBERSHIP_TYPES ||--o{ PAYMENTS : "define"

    MEMBERS ||--o{ MEMBER_SERVICES : "contrata"
    SERVICES ||--o{ MEMBER_SERVICES : "es contratado en"

    MEMBERS ||--o{ LOCKER_ASSIGNMENTS : "recibe"
    LOCKERS ||--o{ LOCKER_ASSIGNMENTS : "se asigna en"

    MEMBERS ||--o{ WORKOUT_ROUTINES : "tiene"
    WORKOUT_ROUTINES ||--o{ ROUTINE_EXERCISES : "contiene"

    MEMBERS ||--o{ DIET_PLANS : "sigue"
    DIET_PLANS ||--o{ DIET_MEALS : "detalla"

    MEMBERS ||--o{ ACCESS_LOGS : "registra"
    PAYMENTS ||--o{ ACCESS_LOGS : "respalda vigencia"
    USERS ||--o{ ACCESS_LOGS : "autoriza o deniega"

    PRODUCTS ||--o{ PRODUCT_SALES : "se vende en"
    MEMBERS ||--o{ PRODUCT_SALES : "compra (opcional)"
    USERS ||--o{ PRODUCT_SALES : "registra venta"
    PRODUCTS ||--o{ PRODUCT_STOCK_MOVEMENTS : "mueve inventario"
    PRODUCT_SALES ||--o{ PRODUCT_STOCK_MOVEMENTS : "genera egreso"
    USERS ||--o{ PRODUCT_STOCK_MOVEMENTS : "ejecuta ajuste"
```

---

## Mapa rápido de trazabilidad

| Bloque | Tablas | Estado |
| :--- | :--- | :--- |
| **Existentes** | `members`, `classes`, `membership_types`, `payments` | Implementadas en `database/schema.sql` (`coverage_start_date`, `coverage_end_date` e `instructor_id` son adiciones propuestas según ADR-003/ADR-004). |
| **Seguridad / Soporte** | `users`, `instructors` | Propuestas (`instructors` sujeta a ADR-003). |
| **Módulo 1 — Servicios** | `services`, `member_services` | Propuestas. |
| **Módulo 2 — Casilleros** | `lockers`, `locker_assignments` | Propuestas. |
| **Módulo 3 — Rutinas** | `workout_routines`, `routine_exercises` | Propuestas. |
| **Módulo 4 — Dietas** | `diet_plans`, `diet_meals` | Propuestas. |
| **Módulo 5 — Accesos** | `access_logs` | Propuesta. |
| **Módulo 6 — Productos** | `products`, `product_sales`, `product_stock_movements` | Propuestas. |

---

## Referencias relacionadas

- [Modelo de Datos Actual](./modelo-datos-actual.md)
- [Modelo de Datos Propuesto](./modelo-datos-propuesto.md)
- [Decisiones Arquitectónicas](../arquitectura/decisiones-arquitectonicas.md)
