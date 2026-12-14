# Investigación Técnica y Decisiones de Diseño: Gestión de Casilleros

**Feature**: `003-gestion-casilleros` | **Fecha**: 2026-12-14 | **Especificación**: [spec.md](spec.md)

Decisiones técnicas para implementar el módulo preservando la arquitectura **Cliente-Servidor** y el patrón **MVC** puro del proyecto (mismo enfoque que `001-exercise-routines`).

---

## 1. Un controlador (`LockerController`) y un modelo (`Locker`)

- **Decision**: Registrar `'locker' => 'LockerController'` en `public/index.php`. El modelo `models/Locker.php` encapsula todo el SQL, incluida la consulta de miembros asignables (no se modifica `Member.php`).
- **Rationale**: Una sola entidad (`lockers`); sigue el patrón `?controller=locker&action=...` de los demás módulos.
- **Alternatives considered**: Modelo separado `LockerAssignment` (descartado: sin historial de asignaciones no hay segunda entidad).

## 2. La asignación vive en la misma tabla `lockers`

- **Decision**: `lockers` guarda `status`, `member_id` y `assigned_at`. No hay tabla de asignaciones.
- **Rationale**: El historial está fuera de alcance (ver Assumptions de la spec). Un casillero tiene a lo sumo un ocupante, por lo que `member_id` + `assigned_at` bastan.
- **Alternatives considered**: Tabla `locker_assignments` (descartada por sobre-ingeniería para esta versión; migrable después).

## 3. Coherencia estado/miembro/fecha garantizada por el motor (FR-015, SC-004)

- **Decision**: `CHECK` de tabla:
  `(status = 'occupied' AND member_id IS NOT NULL AND assigned_at IS NOT NULL) OR (status <> 'occupied' AND member_id IS NULL AND assigned_at IS NULL)`.
- **Rationale**: Hace imposible persistir estados incoherentes, aunque falle la validación del controlador.

## 4. Eliminación de miembro: trigger `BEFORE DELETE`, no `ON DELETE SET NULL`

- **Decision**: `member_id` referencia `members(id)` **sin** acción `SET NULL`. Un trigger `BEFORE DELETE ON members` (función `release_lockers_of_deleted_member()`) libera los casilleros del miembro (`status='available'`, `member_id=NULL`, `assigned_at=NULL`) antes de borrarlo. Función con `CREATE OR REPLACE` y trigger con `DROP TRIGGER IF EXISTS` + `CREATE TRIGGER` para mantener `schema.sql` idempotente.
- **Rationale**: Con `ON DELETE SET NULL` el motor pondría `member_id = NULL` dejando `status = 'occupied'`, lo que violaría el `CHECK` del punto 3 e impediría borrar al miembro. El trigger resuelve FR-012/SC-006 sin modificar `MemberController`.
- **Alternatives considered**:
  - *Modificar `MemberController::delete()`*: descartado, deja el módulo acoplado a código ajeno y sin garantía si otro código borra miembros.
  - *Eliminar el `CHECK`*: descartado, pierde la garantía de SC-004.

## 5. Unicidad e integridad por índices

- **Decision**:
  - `CREATE UNIQUE INDEX IF NOT EXISTS ux_lockers_number_lower ON lockers (LOWER(locker_number))` → número único sin distinguir mayúsculas (FR-003).
  - `CREATE UNIQUE INDEX IF NOT EXISTS ux_lockers_member ON lockers (member_id) WHERE member_id IS NOT NULL` → un casillero por miembro (FR-008).
- **Rationale**: La validación del controlador da mensajes claros, pero solo el índice es seguro ante concurrencia. El modelo captura `SQLSTATE 23505` y lo traduce a error de validación/negocio.

## 6. Asignación y liberación atómicas (FR-015)

- **Decision**: Sentencias únicas condicionadas, y se comprueba `rowCount()`:
  - Asignar: `UPDATE lockers SET status='occupied', member_id=:m, assigned_at=CURRENT_DATE WHERE id=:id AND status='available'`.
  - Liberar: `UPDATE lockers SET status='available', member_id=NULL, assigned_at=NULL WHERE id=:id AND status='occupied'`.
  - Eliminar: `DELETE FROM lockers WHERE id=:id AND status <> 'occupied'`.
- **Rationale**: Evita el patrón leer-validar-escribir con carreras: dos asignaciones simultáneas del mismo casillero, solo una afecta 1 fila.
- **Alternatives considered**: `SELECT ... FOR UPDATE` dentro de transacción (válido pero más código sin beneficio sobre el `UPDATE` condicional).

## 7. Edición no puede producir ni quitar la ocupación

- **Decision**: El formulario de edición ofrece solo `available` / `maintenance`. Si el casillero está `occupied`, el estado se muestra como texto fijo y solo se edita número y ubicación; el servidor ignora cualquier `status` enviado en ese caso. Un intento de pasar un casillero ocupado a `maintenance` (petición manipulada) se rechaza con error de validación (FR-006).

## 8. Operaciones de cambio de estado vía POST

- **Decision**: `release` y `delete` solo aceptan `POST` (formularios pequeños con `onclick="return confirm(...)"`), a diferencia de `delete` por GET del resto de módulos.
- **Rationale**: Una URL GET que modifica datos puede dispararse por un enlace o una imagen embebida (CSRF trivial). El costo es un formulario en línea y un estilo `.inline-form`.
- **Alternatives considered**: GET como los demás módulos (descartado por seguridad; no obliga a cambiar los módulos existentes).

## 9. Miembros asignables

- **Decision**: `Locker::getAssignableMembers()` devuelve miembros `status='active'` sin casillero (`LEFT JOIN lockers ... WHERE l.id IS NULL`). El servidor revalida estado y ausencia de casillero al asignar (no se confía en el selector).

## 10. Semilla idempotente

- **Decision**: 9 casilleros sembrados con `INSERT ... SELECT ... WHERE NOT EXISTS (LOWER(locker_number) = ...)`. El casillero ocupado se inserta con `SELECT m.id, ... FROM members m WHERE m.email = 'juan.perez@email.com'`, de modo que si el miembro no existe simplemente no se siembra.
