---

description: "Lista de tareas ordenadas por dependencias para implementar Gestión de Alimentación (Dieta Semanal)"
---

# Tasks: Gestión de Alimentación (Dieta Semanal)

**Input**: Design documents from `/specs/004-gestion-alimentacion/`

**Prerequisites**: plan.md, spec.md, research.md, data-model.md, contracts/http-routes.md, quickstart.md

**Tests**: No se solicitaron pruebas unitarias automatizadas; la verificación se cubre en la Fase 7 con `quickstart.md` y las puertas del CI.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Paralelizable (archivos distintos, sin dependencias pendientes)
- **[Story]**: `[US1]`..`[US4]`

---

## Phase 1: Setup (Shared Infrastructure)

- [X] T001 Registrar `'diet' => 'DietController'` en el mapa `$controllers` de `public/index.php`, conservando las entradas existentes (`service`, `locker`, ...) y la coma final correcta
- [X] T002 [P] Registrar `'diet' => 'Alimentación'` en `Role::AVAILABLE_MODULES` de `models/Role.php` para que el módulo aparezca en el menú dinámico por rol y en la gestión de permisos _(tras integrar el módulo de accesos de `main`; antes era un enlace fijo en `views/layouts/header.php`)_
- [X] T003 [P] Agregar estilos acotados (`.table-scroll`, `.diet-grid`, `.meal-cell`, `.kcal-over`) reutilizando las variables CSS existentes en `public/assets/css/style.css`

---

## Phase 2: Foundational (Blocking Prerequisites)

**⚠️ CRITICAL**: Ninguna historia puede comenzar hasta completar esta fase

- [X] T004 Agregar a `database/schema.sql` las tablas `diet_plans` y `diet_meals` con `CHECK` de catálogos y rangos, `uq_diet_meals_slot`, los índices `idx_diet_plans_member_id` e `idx_diet_plans_goal_status`, y la semilla idempotente (3 planes y 12 comidas, con `ON CONFLICT ON CONSTRAINT uq_diet_meals_slot DO NOTHING`), según `data-model.md`
- [X] T005 [P] Crear `models/DietPlan.php` con constantes `GOALS` y `STATUSES`, conexión Singleton y lecturas con prepared statements: `getAll(array $filters)` (JOIN `members` y subconsulta agregada `meal_count`; filtros `goal`, `status`, `member_id`/`general`) y `getById()`
- [X] T006 [P] Crear `models/DietMeal.php` con constantes `DAYS` y `MEAL_TYPES` (en orden de visualización), conexión Singleton y lecturas: `getByPlanId()`, `getById()` y `slotExists(int $planId, string $day, string $type, ?int $excludeId)`

**Checkpoint**: BD y modelos de lectura listos

---

## Phase 3: User Story 1 - Consultar y crear planes (P1) 🎯 MVP

**Independent Test**: Abrir `Alimentación`, ver los 3 planes sembrados, crear uno válido y ver errores con datos inválidos conservando lo escrito.

- [X] T007 [US1] Implementar `DietPlan::create(array $data): int` en `models/DietPlan.php`
- [X] T008 [US1] Crear `controllers/DietController.php` con constructor, `index()`, `create()`, `store()` y helpers `private`: `extractFilters()`, `extractPlanInput()`, `validatePlan()`, `normalizePlanPayload()`, `parsePositiveInt()`, `stringLength()`, `requirePost()` y `redirect()`
- [X] T009 [P] [US1] Crear `views/diet/index.php`: tabla (ID, nombre, objetivo, meta kcal, miembro o "General", nº de comidas, estado, acciones), botón "Nuevo Plan" y estado vacío; todo `echo` con `htmlspecialchars`
- [X] T010 [P] [US1] Crear `views/diet/create.php`: formulario `POST` a `store` con errores por campo y valores conservados

**Checkpoint**: MVP — catálogo de planes consultable y registrable

---

## Phase 4: User Story 2 - Editar y eliminar planes (P2)

**Independent Test**: Editar objetivo, miembro y estado de un plan, ver el cambio en el listado y eliminar un plan con comidas comprobando que desaparecen sus comidas.

- [X] T011 [US2] Implementar `DietPlan::update(int $id, array $data): bool` y `DietPlan::delete(int $id): bool` en `models/DietPlan.php`
- [X] T012 [US2] Agregar `edit()`, `update()` y `delete()` (POST) a `DietController` con los redirects de `contracts/http-routes.md`
- [X] T013 [P] [US2] Crear `views/diet/edit.php`
- [X] T014 [US2] Agregar a `views/diet/index.php` el botón "Editar" y el formulario en línea "Eliminar" (`POST`, `confirm()`, `.inline-form`)

---

## Phase 5: User Story 3 - Dieta semanal del plan (P3)

**Independent Test**: Abrir el detalle, ver el cuadro semanal con totales, agregar una comida desde una celda vacía, rechazar un duplicado, editar y eliminar comidas.

- [X] T015 [US3] Implementar en `models/DietMeal.php` `create()`, `update()` y `delete()` capturando `SQLSTATE 23505` en alta y edición (devuelven `0`/`false` ante duplicado)
- [X] T016 [US3] Agregar a `DietController` `show()` con `buildWeeklyGrid()` (agrupa por día y tipo, calcula `$dayTotals`) y las acciones `createMeal()`, `storeMeal()`, `editMeal()`, `updateMeal()` y `deleteMeal()` con `extractMealInput()`, `validateMeal()` y `normalizeMealPayload()`
- [X] T017 [P] [US3] Crear `views/diet/show.php`: ficha del plan, cuadro semanal dentro de `.table-scroll` (filas = días, columnas = tipos, celda con alimentos, kcal, "Editar"/"Eliminar" o "➕ Agregar"), total por día frente a la meta con `.kcal-over`, mensaje de plan vacío
- [X] T018 [P] [US3] Crear `views/diet/meal_create.php` con día y tipo preseleccionables
- [X] T019 [P] [US3] Crear `views/diet/meal_edit.php`
- [X] T020 [US3] Agregar a `views/diet/index.php` el botón "Ver dieta" hacia `show`

---

## Phase 6: User Story 4 - Filtrar planes (P4)

**Independent Test**: Combinar objetivo, estado y miembro (incluido `General`); verificar resultados, mensaje sin coincidencias y "Limpiar filtros".

- [X] T021 [US4] Verificar/completar los filtros de `DietPlan::getAll()` y `DietController::extractFilters()` (solo valores permitidos) y la bandera `$hasActiveFilters`
- [X] T022 [US4] Agregar a `views/diet/index.php` el formulario de filtros GET (sin `required`), selectores que conservan la selección, mensaje de "sin resultados" y enlace "Limpiar filtros"

---

## Phase 7: Polish & Cross-Cutting

- [X] T023 Ejecutar `database/schema.sql` dos veces consecutivas y verificar idempotencia y conteos (`quickstart.md` §2)
- [X] T024 Recorrer los 20 escenarios E2E de `quickstart.md` §4 y las comprobaciones SQL, incluida la eliminación de un miembro con plan asignado
- [ ] T025 Ejecutar `php -l`, `composer lint`, `composer analyse` y los grep de seguridad del CI (`->query(`, `echo` sin `htmlspecialchars`) y corregir hallazgos _(hecho: `php -l` y los grep; pendiente: `phpcs`/`phpstan`, sin `composer` en este equipo — lo ejecutará el CI)_
- [X] T026 Actualizar `README.md` con el módulo Alimentación y marcar las tareas completadas

---

## Dependencies & Execution Order

- Fases 1 y 2 antes de cualquier historia. T004, T005 y T006 pueden avanzar en paralelo entre sí (T005 y T006 dependen de la forma de las tablas de T004 solo para pruebas).
- US1 → US2 → US3 comparten `DietPlan.php`, `DietController.php` e `index.php`, por lo que se implementan en orden de prioridad. Las vistas nuevas (T009/T010/T013/T017/T018/T019) son paralelizables entre sí.
- US3 depende de US1 (existen planes). US4 depende de US1 (listado). Fase 7 al final.

## Implementation Strategy

1. Fases 1–2 → US1 (MVP) → validar.
2. US2 → validar → US3 → validar → US4.
3. Polish con el pipeline del CI.
