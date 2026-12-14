# Módulo 2 — Gestión de Casilleros

> **Estado**: Especificación preliminar (Fase 2). No implementado en código ni en base de datos. Respeta la [Arquitectura Objetivo](../arquitectura/arquitectura-objetivo.md) (PHP + MVC + SSR + PostgreSQL).

---

## 1. Objetivo

Administrar el inventario físico de casilleros del gimnasio, su disponibilidad, estado de mantenimiento y las asignaciones activas e históricas a los miembros, garantizando que un mismo casillero nunca sea asignado simultáneamente a más de un miembro.

---

## 2. Alcance funcional

- Registrar nuevos casilleros (código único, ubicación/zona, tamaño, observaciones).
- Consultar el listado de casilleros con filtro por estado (`available`, `occupied`, `maintenance`) y zona.
- Editar información del casillero y marcarlo en mantenimiento (cuando no esté ocupado).
- Asignar un casillero disponible a un miembro activo.
- Liberar un casillero ocupado registrando fecha/hora de liberación.
- Consultar disponibilidad actual y consultar el historial completo de asignaciones por casillero o por miembro.

---

## 3. Usuarios y permisos (Roles)

| Rol | Catálogo (`lockers`) | Asignación / Liberación / Historial (`locker_assignments`) |
| :--- | :--- | :--- |
| `admin` | Lectura, creación, edición, marcar mantenimiento | Lectura, asignar, liberar, historial |
| `employee` | Lectura, marcar mantenimiento | Lectura, asignar, liberar, historial |
| `instructor` | Lectura | Lectura |

---

## 4. Operaciones CRUD y acciones HTTP

| Acción (`?controller=locker&action=...`) | Método HTTP | Descripción |
| :--- | :--- | :--- |
| `index` | `GET` | Listado de casilleros con disponibilidad, ocupante actual y filtros |
| `create` | `GET` | Formulario para registrar casillero |
| `store` | `POST` | Crea casillero en `lockers` |
| `edit` | `GET` | Formulario para editar casillero (`id`) |
| `update` | `POST` | Actualiza datos del casillero |
| `assignForm` | `GET` | Formulario para asignar un casillero disponible a un miembro |
| `assignStore` | `POST` | Transacción: inserta en `locker_assignments` y marca `lockers.status = 'occupied'` |
| `release` | `POST` | Transacción: cierra asignación activa (`released`, `released_at = NOW()`) y marca `lockers.status = 'available'` |
| `history` | `GET` | Historial de asignaciones filtrable por `locker_id` o `member_id` |

---

## 5. Reglas de negocio

1. **Exclusividad de asignación (regla obligatoria)**: un casillero **no puede estar asignado simultáneamente a más de un miembro**. Se aplica en dos niveles:
   - **Nivel PostgreSQL**: índice único parcial `uq_locker_active_assignment ON locker_assignments(locker_id) WHERE status = 'active'`.
   - **Nivel transacción PHP/PDO**: `BEGIN` -> `SELECT status FROM lockers WHERE id = :id FOR UPDATE` -> validar `status === 'available'` -> insertar en `locker_assignments` -> actualizar `lockers.status = 'occupied'` -> `COMMIT` (o `ROLLBACK`).
2. **Casilleros en mantenimiento**: un casillero con `status = 'maintenance'` no puede asignarse; un casillero con `status = 'occupied'` no puede pasar a `'maintenance'` sin liberarse previamente.
3. **Miembro activo**: solo se asignan casilleros a miembros con `members.status = 'active'`.
4. **Liberación controlada**: solo se puede liberar una asignación con `status = 'active'`; al liberar, se registra `released_at = CURRENT_TIMESTAMP` y el casillero regresa a `'available'`.
5. **Trazabilidad**: nunca se eliminan registros de `locker_assignments`.

---

## 6. Validaciones (Servidor obligatorio)

- `code`: requerido, 2–20 caracteres alfanuméricos/guion, único en `lockers`.
- `location`: requerido, 2–100 caracteres.
- `size`: lista blanca `['small', 'medium', 'large']`.
- `status` (`lockers`): lista blanca `['available', 'occupied', 'maintenance']` (sin permitir cambiar manualmente a `occupied` sin registro en `locker_assignments`).
- `locker_id` y `member_id`: enteros positivos existentes; miembro en estado `'active'`.
- `expected_end_date`: opcional, fecha válida `>= CURRENT_DATE`.
- Verificación de método `POST` y token CSRF en todas las mutaciones.

---

## 7. Relaciones con módulos existentes

- **`members`**: relación `1:N` hacia `locker_assignments(member_id)` (`ON DELETE RESTRICT`). Permite saber qué casillero ocupa un miembro y consultar su historial.

---

## 8. Diseño de datos

### Tablas propuestas

#### `lockers`
- **PK**: `id SERIAL PRIMARY KEY`
- **Campos**: `code VARCHAR(20) NOT NULL`, `location VARCHAR(100) NOT NULL`, `size VARCHAR(20) NOT NULL DEFAULT 'medium'`, `status VARCHAR(20) NOT NULL DEFAULT 'available'`, `notes TEXT`, `created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`, `updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`.
- **Restricciones**: `UNIQUE (code)`, `CHECK (size IN ('small', 'medium', 'large'))`, `CHECK (status IN ('available', 'occupied', 'maintenance'))`.
- **Índices**: PK en `id`, `UNIQUE` en `code`, `idx_lockers_status (status)`.

#### `locker_assignments`
- **PK**: `id SERIAL PRIMARY KEY`
- **FKs**:
  - `locker_id INTEGER NOT NULL REFERENCES lockers(id) ON DELETE RESTRICT`
  - `member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE RESTRICT`
- **Campos**: `assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`, `expected_end_date DATE`, `released_at TIMESTAMP`, `status VARCHAR(20) NOT NULL DEFAULT 'active'`, `notes TEXT`, `created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`.
- **Restricciones**: `CHECK (status IN ('active', 'released'))`, `CHECK (released_at IS NULL OR released_at >= assigned_at)`.
- **Índices**:
  - **`uq_locker_active_assignment`**: `UNIQUE (locker_id) WHERE status = 'active'` *(garantía anti-doble asignación)*.
  - `idx_locker_assignments_member (member_id, status)`.

---

## 9. Estructura MVC

- **Controlador**: `controllers/LockerController.php` (`class LockerController`).
- **Modelos**:
  - `models/Locker.php` (`class Locker`): CRUD de casilleros, consulta de disponibles y actualización de estado.
  - `models/LockerAssignment.php` (`class LockerAssignment`): asignación transaccional, liberación transaccional, consulta de asignación activa e historial con `JOIN`.
- **Vistas**:
  - `views/lockers/index.php` (tabla con badges de disponibilidad, ocupante actual y botón liberar vía formulario `POST`).
  - `views/lockers/create.php`.
  - `views/lockers/edit.php`.
  - `views/lockers/assign.php` (selección de casillero disponible y miembro activo).
  - `views/lockers/history.php` (historial de asignaciones con filtros).

---

## 10. Casos de uso principales

1. **CU-CAS-01**: El administrador registra el casillero `L-001` en "Vestuario Hombres", tamaño `medium`, estado `available`.
2. **CU-CAS-02**: El empleado asigna `L-001` a un miembro activo; el casillero cambia automáticamente a `occupied`.
3. **CU-CAS-03**: Otro empleado intenta asignar `L-001` a un segundo miembro; el sistema bloquea la operación e informa que ya está ocupado.
4. **CU-CAS-04**: El empleado libera `L-001`; la asignación pasa a `released` con marca temporal y el casillero vuelve a `available`.
5. **CU-CAS-05**: El empleado marca `L-002` en estado `maintenance` para reparación.

---

## 11. Casos de prueba

| ID | Escenario | Resultado esperado |
| :--- | :--- | :--- |
| **CP-CAS-01** | Crear casillero con código único válido | Inserta con `status = 'available'`. |
| **CP-CAS-02** | Crear casillero con `code` duplicado | Rechaza con error de validación amigable. |
| **CP-CAS-03** | Asignar casillero `available` a miembro `active` | Transacción exitosa: crea fila `active` en `locker_assignments` y actualiza `lockers.status = 'occupied'`. |
| **CP-CAS-04** | Intentar asignar un casillero ya `occupied` (incluso por POST directo o concurrencia) | Rechazado por validación + índice único parcial `uq_locker_active_assignment`; transacción hace `ROLLBACK`. |
| **CP-CAS-05** | Intentar asignar un casillero en `maintenance` | Rechazado con mensaje controlado. |
| **CP-CAS-06** | Intentar pasar a `maintenance` un casillero `occupied` sin liberarlo | Rechazado hasta que se libere primero. |
| **CP-CAS-07** | Liberar casillero ocupado (`POST` + CSRF) | Registra `released_at`, cambia asignación a `released` y casillero a `available`. |
| **CP-CAS-08** | Consultar historial de asignaciones de un casillero | Muestra asignaciones pasadas y actuales ordenadas cronológicamente. |
