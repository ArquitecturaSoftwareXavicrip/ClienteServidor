# Modelo de Datos: Gestión de Casilleros

**Feature**: `003-gestion-casilleros` | **Fecha**: 2026-12-14 | **Base**: [spec.md](spec.md), [research.md](research.md)

---

## 1. Diagrama Entidad-Relación (PostgreSQL)

```text
+--------------------+            +----------------------------------------+
|      members       |            |                lockers                 |
+--------------------+            +----------------------------------------+
| PK id              |<--0..1-----| PK id                                  |
|    name            |  trigger   | FK member_id (NULL allowed, UNIQUE)    |
|    email (UNIQUE)  |  libera    |    locker_number (VARCHAR 20, UNIQUE   |
|    status          |  casillero |        case-insensitive)               |
|    ...             |            |    location (VARCHAR 30)               |
+--------------------+            |    status ('available'|'occupied'|     |
                                  |            'maintenance')              |
                                  |    assigned_at (DATE, NULL)            |
                                  |    created_at (TIMESTAMP)              |
                                  +----------------------------------------+
```

---

## 2. Tabla `lockers` (nueva en `database/schema.sql`)

| Columna | Tipo PostgreSQL | Restricciones | Default | Descripción |
|---------|-----------------|---------------|---------|-------------|
| `id` | `SERIAL` | `PRIMARY KEY` | Autoincremental | Identificador |
| `locker_number` | `VARCHAR(20)` | `NOT NULL` | — | Número/código visible (ej. `A-01`) |
| `location` | `VARCHAR(30)` | `NOT NULL`, `CHECK (location IN ('Zona A','Zona B','Vestidor Hombres','Vestidor Mujeres','Planta Alta'))` | — | Ubicación física |
| `status` | `VARCHAR(20)` | `NOT NULL`, `CHECK (status IN ('available','occupied','maintenance'))` | `'available'` | Estado operativo |
| `member_id` | `INTEGER` | `NULL`, `REFERENCES members(id)` (sin acción referencial; ver trigger) | `NULL` | Miembro ocupante |
| `assigned_at` | `DATE` | `NULL` | `NULL` | Fecha de asignación |
| `created_at` | `TIMESTAMP` | `NOT NULL` | `CURRENT_TIMESTAMP` | Fecha de registro |

**Restricción de coherencia** (`chk_lockers_assignment`):

```sql
CHECK (
    (status = 'occupied' AND member_id IS NOT NULL AND assigned_at IS NOT NULL)
    OR
    (status <> 'occupied' AND member_id IS NULL AND assigned_at IS NULL)
)
```

**Índices**:
- `ux_lockers_number_lower` — `UNIQUE (LOWER(locker_number))`.
- `ux_lockers_member` — `UNIQUE (member_id) WHERE member_id IS NOT NULL`.
- `idx_lockers_status_location` — `(status, location)` para filtros.

Las etiquetas visibles en español para `status` (`Disponible`, `Ocupado`, `Mantenimiento`) viven en el modelo (`Locker::STATUSES`), igual que en `Routine`.

---

## 3. Trigger de borrado de miembro

```sql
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
```

> `EXECUTE FUNCTION` requiere PostgreSQL 11+ (el proyecto usa 12+/14).

---

## 4. Reglas de validación (servidor)

| Campo | Regla | Mensaje |
|-------|-------|---------|
| `locker_number` | `trim`, obligatorio, 1–20 caracteres, único (case-insensitive, excluyendo el propio id en edición) | `El número del casillero es obligatorio.` / `No puede superar 20 caracteres.` / `Ya existe un casillero con ese número.` |
| `location` | Debe pertenecer a `Locker::LOCATIONS` | `Seleccione una ubicación válida.` |
| `status` (alta) | `available` o `maintenance` | `Seleccione un estado válido.` |
| `status` (edición) | Si el casillero está `occupied`: se ignora el valor enviado. Si no: `available` o `maintenance` | `Seleccione un estado válido.` |
| `member_id` (asignar) | Entero > 0, miembro existente y `active`, sin casillero | `Seleccione un miembro válido.` / `El miembro no está activo.` / `El miembro ya tiene el casillero X.` |

## 5. Transiciones de estado

```text
        crear                 asignar (solo miembro active, 1 por miembro)
  ─────────────► available ───────────────────────────────► occupied
                  ▲  │  ▲                                      │
        editar    │  │  │            liberar (confirmado)      │
   maintenance ◄──┘  │  └──────────────────────────────────────┘
        └────────────┘        (borrar miembro → libera igual)
  maintenance ⇄ available: solo por edición. occupied → maintenance: prohibido.
```

## 6. Datos semilla (idempotentes)

| Número | Ubicación | Estado | Miembro |
|--------|-----------|--------|---------|
| `A-01` | Zona A | available | — |
| `A-02` | Zona A | occupied | Juan Pérez (`juan.perez@email.com`) |
| `A-03` | Zona A | maintenance | — |
| `B-01` | Zona B | available | — |
| `B-02` | Zona B | available | — |
| `VH-01` | Vestidor Hombres | available | — |
| `VH-02` | Vestidor Hombres | available | — |
| `VM-01` | Vestidor Mujeres | available | — |
| `VM-02` | Vestidor Mujeres | available | — |

Cada fila: `INSERT ... SELECT ... WHERE NOT EXISTS (SELECT 1 FROM lockers WHERE LOWER(locker_number) = LOWER('...'))`. La fila ocupada se obtiene de `FROM members m WHERE m.email = 'juan.perez@email.com'`.
