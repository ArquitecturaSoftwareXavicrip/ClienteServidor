---

description: "Lista de tareas ordenadas por dependencias para implementar Gestión de Casilleros"
---

# Tasks: Gestión de Casilleros

**Input**: Design documents from `/specs/003-gestion-casilleros/`

**Prerequisites**: plan.md, spec.md, research.md, data-model.md, contracts/http-routes.md, quickstart.md

**Tests**: No se solicitaron pruebas unitarias automatizadas; la verificación se cubre en la Fase 7 con `quickstart.md` y las puertas del CI.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Paralelizable (archivos distintos, sin dependencias pendientes)
- **[Story]**: `[US1]`..`[US4]`

---

## Phase 1: Setup (Shared Infrastructure)

- [X] T001 Registrar `'locker' => 'LockerController'` en el mapa `$controllers` de `public/index.php`
- [X] T002 [P] Agregar el enlace `"Casilleros"` hacia `/index.php?controller=locker&action=index` y los mensajes `assigned`, `released`, `locker_unavailable`, `locker_occupied`, `release_failed` en `views/layouts/header.php`
- [X] T003 [P] Agregar el estilo `.inline-form` (formulario en línea dentro de celdas de acciones) reutilizando variables existentes en `public/assets/css/style.css`

---

## Phase 2: Foundational (Blocking Prerequisites)

**⚠️ CRITICAL**: Ninguna historia puede comenzar hasta completar esta fase

- [X] T004 Agregar a `database/schema.sql` la tabla `lockers` con `CHECK` de catálogos y de coherencia `chk_lockers_assignment`, índices `ux_lockers_number_lower`, `ux_lockers_member`, `idx_lockers_status_location`, la función `release_lockers_of_deleted_member()` con el trigger `trg_release_lockers_on_member_delete` y la semilla idempotente de 9 casilleros, según `data-model.md`
- [X] T005 Crear `models/Locker.php` con constantes `LOCATIONS`, `STATUSES` (`available`/`occupied`/`maintenance` → etiquetas) y `EDITABLE_STATUSES`, conexión Singleton y lecturas con prepared statements: `getAll(array $filters)` (JOIN `members`, filtros por `status`, `location`, `member_id`, orden por `locker_number`), `getById()`, `numberExists(string $number, ?int $excludeId)` y `getAssignableMembers()` (miembros `active` sin casillero)

**Checkpoint**: BD y modelo de lectura listos

---

## Phase 3: User Story 1 - Consultar y registrar casilleros (P1) 🎯 MVP

**Independent Test**: Abrir `Casilleros`, ver los 9 sembrados, crear uno válido y ver errores con datos inválidos o duplicados conservando lo escrito.

- [X] T006 [US1] Implementar `Locker::create(array $data): int` en `models/Locker.php` capturando `SQLSTATE 23505` para duplicados
- [X] T007 [US1] Crear `controllers/LockerController.php` con constructor, `index()`, `create()`, `store()` y helpers `private`: `extractFilters()`, `extractLockerInput()`, `validateLocker()` (trim, longitud, catálogo, unicidad), `parsePositiveInt()`, `stringLength()` y `redirect()`
- [X] T008 [P] [US1] Crear `views/lockers/index.php`: tabla (ID, número, ubicación, estado con badge, miembro o "—", fecha de asignación, acciones), botón "Nuevo Casillero", estado vacío; todo `echo` con `htmlspecialchars`
- [X] T009 [P] [US1] Crear `views/lockers/create.php`: formulario `POST` a `store` con errores por campo y valores conservados

**Checkpoint**: MVP — inventario consultable y registrable

---

## Phase 4: User Story 2 - Asignar y liberar (P2)

**Independent Test**: Asignar un disponible, ver `Ocupado` con miembro y fecha; liberarlo; verificar rechazos (ocupado, mantenimiento, segundo casillero, miembro inactivo).

- [X] T010 [US2] Implementar en `models/Locker.php` `assign(int $id, int $memberId): bool` y `release(int $id): bool` como `UPDATE` atómicos condicionados por estado con verificación de `rowCount()`, y captura de `23505` en `assign` (miembro con casillero previo)
- [X] T011 [US2] Agregar a `LockerController` las acciones `assign()`, `storeAssignment()` y `release()` (POST) con validación de miembro (existe, `active`, sin casillero) y redirecciones según `contracts/http-routes.md`
- [X] T012 [P] [US2] Crear `views/lockers/assign.php`: datos del casillero y selector de miembros asignables con error por campo
- [X] T013 [US2] Agregar a `views/lockers/index.php` el botón "Asignar" (solo `available`) y el formulario en línea "Liberar" (solo `occupied`) con `confirm()`

---

## Phase 5: User Story 3 - Editar y eliminar (P3)

**Independent Test**: Editar ubicación de un ocupado, alternar `available` ⇄ `maintenance`, rechazar `occupied → maintenance`, eliminar uno disponible y rechazar eliminar uno ocupado.

- [X] T014 [US3] Implementar `Locker::update(int $id, array $data): bool` (ignora `status` si el casillero está ocupado) y `Locker::delete(int $id): bool` (`DELETE ... WHERE status <> 'occupied'`) en `models/Locker.php`
- [X] T015 [US3] Agregar `edit()`, `update()` y `delete()` (POST) a `LockerController` con las reglas de `data-model.md` §4 y los redirects de `contracts/http-routes.md`
- [X] T016 [P] [US3] Crear `views/lockers/edit.php`: estado como selector `available`/`maintenance`, o texto fijo si el casillero está ocupado
- [X] T017 [US3] Agregar a `views/lockers/index.php` el botón "Editar" y el formulario en línea "Eliminar" (`POST`, `confirm()`)

---

## Phase 6: User Story 4 - Filtrar (P4)

**Independent Test**: Combinar estado, ubicación y miembro; verificar resultados, mensaje sin coincidencias y "Limpiar filtros".

- [X] T018 [US4] Verificar/completar los filtros de `Locker::getAll()` y `LockerController::extractFilters()` (valores permitidos únicamente) y la bandera `$hasActiveFilters`
- [X] T019 [US4] Agregar a `views/lockers/index.php` el formulario de filtros GET (sin `required`), selectores conservando la selección, mensaje de "sin resultados" y enlace "Limpiar filtros"

---

## Phase 7: Polish & Cross-Cutting

- [X] T020 Ejecutar `database/schema.sql` dos veces consecutivas y verificar idempotencia, conteos y trigger (`quickstart.md` §2)
- [X] T021 Recorrer los 18 escenarios E2E de `quickstart.md` §4, incluida la eliminación de un miembro con casillero y la consulta de coherencia SC-004
- [ ] T022 Ejecutar `php -l`, `composer lint`, `composer analyse` y los grep de seguridad del CI (`->query(`, `echo` sin `htmlspecialchars`) y corregir hallazgos _(hecho: `php -l` y los grep; pendiente: `phpcs`/`phpstan`, sin `composer` en este equipo — lo ejecutará el CI)_
- [X] T023 Actualizar `README.md` con el módulo Casilleros y marcar T001–T022 como completadas

---

## Dependencies & Execution Order

- Fase 1 y 2 antes de cualquier historia. T004 y T005 pueden ir en paralelo entre sí.
- US1 → US2 → US3 comparten `models/Locker.php`, `LockerController.php` e `index.php`, por lo que se implementan en orden de prioridad. Las vistas nuevas (T008/T009/T012/T016) son paralelizables entre sí.
- US4 depende de US1 (listado). Fase 7 al final.

## Implementation Strategy

1. Fases 1–2 → US1 (MVP) → validar.
2. US2 → validar → US3 → validar → US4.
3. Polish con el pipeline del CI.
