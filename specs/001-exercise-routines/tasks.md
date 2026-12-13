---

description: "Lista de tareas ordenadas por dependencias para implementar Gestión de Rutinas de Ejercicios"
---

# Tasks: Gestión de Rutinas de Ejercicios

**Input**: Design documents from `/specs/001-exercise-routines/`

**Prerequisites**: plan.md (required), spec.md (required), research.md, data-model.md, contracts/http-routes.md, quickstart.md

**Tests**: No se solicitaron pruebas unitarias automatizadas en `spec.md`; las verificaciones de calidad, seguridad y escenarios E2E se cubren en la Fase 7 (Polish) conforme a `quickstart.md` y la Constitución.

**Organization**: Las tareas están agrupadas por historia de usuario para permitir implementación y verificación independiente por incremento.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Puede ejecutarse en paralelo (archivos distintos, sin dependencias sobre tareas incompletas)
- **[Story]**: Historia de usuario a la que pertenece la tarea (`[US1]`, `[US2]`, `[US3]`, `[US4]`)
- Todas las descripciones incluyen rutas exactas de archivos en el repositorio

## Path Conventions

- Estructura MVC en la raíz del repositorio: `database/`, `models/`, `controllers/`, `views/`, `public/`.

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Integración mínima del módulo en el router, navegación y hoja de estilos compartida

- [X] T001 Registrar `'routine' => 'RoutineController'` en el mapa `$controllers` manteniendo comentarios `SERVIDOR` y estándar PSR-12 en `public/index.php`
- [X] T002 [P] Agregar el enlace de navegación `"Rutinas"` hacia `/index.php?controller=routine&action=index` en `views/layouts/header.php`
- [X] T003 [P] Agregar estilos responsivos acotados (`.filter-form`, `.routine-summary`, `.detail-grid`, `.actions-inline`, `.badge-info`) reutilizando las variables CSS existentes en `public/assets/css/style.css`

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Esquema de base de datos, datos semilla idempotentes y modelos base necesarios antes de cualquier historia de usuario

**⚠️ CRITICAL**: Ninguna historia de usuario puede comenzar hasta completar esta fase

- [X] T004 Agregar las tablas `routines` y `routine_exercises`, restricciones e índices (`idx_routines_member_id`, `idx_routines_difficulty_status`, `idx_routine_exercises_routine_id`) y la siembra idempotente inicial (3 rutinas y 9 ejercicios) en `database/schema.sql` según `data-model.md` (`routines.id`, `routines.member_id`, `routines.name`, `routines.goal`, `routines.difficulty`, `routines.duration_minutes`, `routines.frequency`, `routines.description`, `routines.status`, `routines.created_at`, `routine_exercises.id`, `routine_exercises.routine_id`, `routine_exercises.name`, `routine_exercises.muscle_group`, `routine_exercises.sets`, `routine_exercises.reps`, `routine_exercises.rest_seconds`, `routine_exercises.exercise_order`, `routine_exercises.notes`, `routine_exercises.created_at`)
- [X] T005 [P] Crear el modelo base `Routine` con constantes de catálogo (`GOALS`, `DIFFICULTIES`, `STATUSES`), conexión Singleton `Database::getInstance()->getConnection()` y consultas de lectura con prepared statements (`getAll()`, `getById()` con `LEFT JOIN members` y conteo `exercise_count` compatible con `GROUP BY` estricto en PostgreSQL) en `models/Routine.php` según `data-model.md` (`routines.goal`, `routines.difficulty`, `routines.status`, `routines.member_id`)
- [X] T006 [P] Crear el modelo base `RoutineExercise` con constante `MUSCLE_GROUPS`, conexión Singleton `Database::getInstance()->getConnection()` y consultas de lectura con prepared statements (`getByRoutineId()`, `getById()`, `getNextOrder()`) en `models/RoutineExercise.php` según `data-model.md` (`routine_exercises.muscle_group`, `routine_exercises.routine_id`, `routine_exercises.exercise_order`)

**Checkpoint**: Base lista — las historias de usuario pueden implementarse en orden de prioridad o en paralelo donde no compartan archivo

---

## Phase 3: User Story 1 - Consultar y crear rutinas de ejercicios (Priority: P1) 🎯 MVP

**Goal**: Permitir acceder al módulo "Rutinas" desde el menú principal, visualizar el catálogo de rutinas y registrar nuevas rutinas con validación autoritativa en el servidor

**Independent Test**: Navegar a `/index.php?controller=routine&action=index`, verificar las 3 rutinas iniciales sembradas, crear una rutina válida desde `/index.php?controller=routine&action=create` y comprobar que aparece en el listado con alerta de éxito; enviar datos inválidos y verificar que se muestran errores por campo conservando lo escrito

### Implementation for User Story 1

- [X] T007 [US1] Implementar `Routine::create(array $data)` usando prepared statements PDO en `models/Routine.php` según `data-model.md` (`routines.member_id`, `routines.name`, `routines.goal`, `routines.difficulty`, `routines.duration_minutes`, `routines.frequency`, `routines.description`, `routines.status`)
- [X] T008 [US1] Crear `RoutineController` con acciones `index()`, `create()`, `store()` (con guardia `POST` obligatoria) y validación `validateRoutine()` con helper `stringLength()` compatible UTF-8 (verificando existencia de miembro mediante `Member::getById()`, preservando entradas ante error y redirigiendo PRG a `index&success=created`) en `controllers/RoutineController.php` según `contracts/http-routes.md` y `data-model.md` (`routines.name`, `routines.goal`, `routines.difficulty`, `routines.duration_minutes`, `routines.frequency`, `routines.member_id`, `routines.description`, `routines.status`)
- [X] T009 [P] [US1] Crear vista de listado de rutinas sanitizada con `htmlspecialchars()` (tabla resumida, etiqueta `"General"` sin miembro asignado, conteo de ejercicios, badge de estado y botón `"➕ Nueva Rutina"`) en `views/routines/index.php`
- [X] T010 [P] [US1] Crear vista de formulario de creación de rutina sanitizada con mensajes de error por campo y preservación de valores ingresados en `views/routines/create.php` según `contracts/http-routes.md`

**Checkpoint**: Al terminar esta fase, US1 funciona de forma independiente como MVP navegable y validable

---

## Phase 4: User Story 2 - Editar y eliminar rutinas de ejercicios (Priority: P2)

**Goal**: Permitir editar todos los campos, estado y asignación de una rutina existente, y eliminar rutinas previa confirmación con borrado en cascada de sus ejercicios

**Independent Test**: Abrir la edición de una rutina existente, cambiar estado a `"Inactiva"` y reasignar o liberar miembro verificando persistencia; probar edición inválida verificando que los cambios introducidos se conservan en pantalla con errores; eliminar una rutina con ejercicios confirmando el diálogo y verificar que desaparecen tanto la rutina como sus ejercicios

### Implementation for User Story 2

- [X] T011 [US2] Implementar `Routine::update(int $id, array $data)` y `Routine::delete(int $id)` usando prepared statements PDO en `models/Routine.php` según `data-model.md` (`routines.id`, `routines.member_id`, `routines.name`, `routines.goal`, `routines.difficulty`, `routines.duration_minutes`, `routines.frequency`, `routines.description`, `routines.status`)
- [X] T012 [US2] Agregar acciones `edit()`, `update()` (con guardia `POST` y combinando `$_POST` sobre los datos existentes cuando haya errores para cumplir `FR-005`) y `delete()` (validando existencia previa por `FR-015` y aplicando PRG) en `controllers/RoutineController.php` según `contracts/http-routes.md`
- [X] T013 [P] [US2] Crear vista de formulario de edición de rutina sanitizada (cambio de estado `Activa`/`Inactiva`, asignación/desasignación de miembro y preservación de valores ante error) en `views/routines/edit.php`
- [X] T014 [US2] Agregar enlaces de acción `"Editar"` y `"Eliminar"` (con confirmación `onclick="return confirm(...)"`) en cada fila de `views/routines/index.php`

**Checkpoint**: US1 y US2 operan de manera completa e independiente

---

## Phase 5: User Story 3 - Gestionar los ejercicios de una rutina (Priority: P3)

**Goal**: Permitir abrir el detalle de una rutina para consultar su ficha y su lista ordenada de ejercicios, además de agregar, editar y eliminar ejercicios individuales

**Independent Test**: Abrir `/index.php?controller=routine&action=show&id={id}` para una rutina, agregar dos ejercicios en distinto orden, verificar el ordenamiento en pantalla y el incremento del contador en el listado, editar un ejercicio y eliminar el otro conservando intactos la rutina y el ejercicio restante

### Implementation for User Story 3

- [X] T015 [US3] Implementar `RoutineExercise::create(array $data)`, `RoutineExercise::update(int $id, array $data)` y `RoutineExercise::delete(int $id)` usando prepared statements PDO en `models/RoutineExercise.php` según `data-model.md` (`routine_exercises.id`, `routine_exercises.routine_id`, `routine_exercises.name`, `routine_exercises.muscle_group`, `routine_exercises.sets`, `routine_exercises.reps`, `routine_exercises.rest_seconds`, `routine_exercises.exercise_order`, `routine_exercises.notes`)
- [X] T016 [US3] Agregar acciones `show()`, `createExercise()`, `storeExercise()`, `editExercise()`, `updateExercise()` (con guardia `POST` en `storeExercise`/`updateExercise`), `deleteExercise()` (incluyendo fallback `show&id={routine_id}&error=delete_failed`) y validación `validateExercise()` (verificando existencia de rutina/ejercicio, preservando entradas en error y aplicando PRG a `show&id={routine_id}`) en `controllers/RoutineController.php` según `contracts/http-routes.md` y `data-model.md` (`routine_exercises.name`, `routine_exercises.muscle_group`, `routine_exercises.sets`, `routine_exercises.reps`, `routine_exercises.rest_seconds`, `routine_exercises.exercise_order`, `routine_exercises.notes`)
- [X] T017 [P] [US3] Crear vista de detalle de rutina sanitizada (ficha resumen de la rutina, acciones `"Editar rutina"` y `"Eliminar rutina"` con `confirm()`, mensaje cuando no hay ejercicios, tabla ordenada de ejercicios, acciones de agregar/editar/eliminar ejercicio y volver al listado) en `views/routines/show.php` según `contracts/http-routes.md`
- [X] T018 [P] [US3] Crear vista de formulario para agregar ejercicio a una rutina con orden sugerido, errores por campo y preservación de valores en `views/routines/exercise_create.php` según `contracts/http-routes.md`
- [X] T019 [P] [US3] Crear vista de formulario para editar un ejercicio existente con errores por campo y preservación de valores en `views/routines/exercise_edit.php` según `contracts/http-routes.md`
- [X] T020 [US3] Agregar enlace `"Ver Ejercicios"` hacia `action=show&id=...` en cada fila de `views/routines/index.php`

**Checkpoint**: US1, US2 y US3 operan de forma completa e independiente

---

## Phase 6: User Story 4 - Filtrar rutinas por criterios clave (Priority: P4)

**Goal**: Permitir filtrar el listado de rutinas por nivel de dificultad, estado y/o miembro asignado (incluyendo `"General"`) con opción para limpiar filtros

**Independent Test**: En `/index.php?controller=routine&action=index`, aplicar filtros individuales y combinados por dificultad, estado y miembro/`"General"`, comprobar coincidencia exacta de resultados, probar una combinación sin coincidencias verificando el mensaje vacío y usar `"Limpiar filtros"` para restaurar el catálogo completo

### Implementation for User Story 4

- [X] T021 [US4] Extender `Routine::getAll(array $filters = [])` con filtrado parametrizado por `difficulty`, `status` y `member_id` (incluyendo `'general'` para `member_id IS NULL`) usando prepared statements PDO en `models/Routine.php` según `data-model.md` (`routines.difficulty`, `routines.status`, `routines.member_id`)
- [X] T022 [US4] Actualizar `RoutineController::index()` para normalizar/validar filtros `GET` (`difficulty`, `status`, `member_id`), consultar `Routine::getAll($filters)` y pasar `$filters` y `$members` a la vista en `controllers/RoutineController.php` según `contracts/http-routes.md`
- [X] T023 [US4] Agregar barra de filtros `GET` (selectores de dificultad, estado y miembro/`General` sin atributos `required`, botón `"Filtrar"` y enlace `"Limpiar filtros"`) y estado vacío diferenciado para búsquedas sin resultados en `views/routines/index.php`

**Checkpoint**: Todas las historias de usuario (US1–US4) están completas y verificables por separado

---

## Phase 7: Polish & Cross-Cutting Concerns

**Purpose**: Auditoría arquitectónica, calidad de código, seguridad DevSecOps y validación integral

- [X] T024 Auditar todos los archivos creados y modificados (`database/schema.sql`, `models/Routine.php`, `models/RoutineExercise.php`, `controllers/RoutineController.php`, `views/routines/*.php`, `views/layouts/header.php`, `public/index.php`, `public/assets/css/style.css`) verificando comentarios `CLIENTE`/`SERVIDOR`, estándar PSR-12, tipado compatible con PHPStan nivel 5 y reglas DevSecOps (cero `->query()`, cero `echo.*$` sin `htmlspecialchars`, cero funciones peligrosas)
- [X] T025 Ejecutar las validaciones disponibles de `specs/001-exercise-routines/quickstart.md` (chequeos estáticos grep y, si el entorno cuenta con `php`/`psql`/`composer`, `php -l`, `composer lint`, `composer analyse` y doble ejecución idempotente de `database/schema.sql`) registrando resultados

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: Sin dependencias — inicia de inmediato (`T001`–`T003`, con `T002` y `T003` en paralelo).
- **Foundational (Phase 2)**: Depende de Setup o puede ejecutarse junto con Phase 1 sin conflicto de archivos — **BLOQUEA** todas las historias de usuario (`T004` primero para definición de esquema/catálogos, luego `T005` y `T006` en paralelo).
- **User Story 1 (Phase 3 - P1 🎯 MVP)**: Depende de `T004` y `T005` (y de Phase 1 para navegabilidad completa).
- **User Story 2 (Phase 4 - P2)**: Depende de `T005` y de la base de `RoutineController` (`T008`) y `views/routines/index.php` (`T009`).
- **User Story 3 (Phase 5 - P3)**: Depende de `T005`, `T006` y de `RoutineController` (`T008`); las vistas `T017`, `T018`, `T019` son paralelas entre sí.
- **User Story 4 (Phase 6 - P4)**: Depende de `T005`, `T008` y `T009` (modifica `models/Routine.php`, `controllers/RoutineController.php` y `views/routines/index.php`).
- **Polish (Phase 7)**: Depende de que todas las historias deseadas estén implementadas (`T024` -> `T025`).

### User Story Dependencies

- **US1 (P1)**: Independiente tras Phase 2 — entrega el MVP completo de consulta y alta de rutinas.
- **US2 (P2)**: Extiende el CRUD de rutinas iniciado en US1 (`Routine.php`, `RoutineController.php`, `views/routines/index.php`) añadiendo edición y borrado en cascada.
- **US3 (P3)**: Independiente de US2 tras `T006` y `T008`; añade el detalle y gestión completa de ejercicios.
- **US4 (P4)**: Independiente de US2 y US3 tras US1; añade filtrado `GET` en el listado.

### Within Each User Story

1. Métodos del modelo (`models/*.php`) antes de las acciones del controlador (`controllers/RoutineController.php`).
2. Controlador antes o en paralelo con las vistas dedicadas (`views/routines/*.php`) una vez fijados los contratos en `contracts/http-routes.md`.
3. Integración final en `views/routines/index.php` cuando múltiples historias agregan enlaces/controles al listado (`T009` -> `T014` -> `T020` -> `T023`).

### Parallel Opportunities

- **Phase 1**: `T002` (`views/layouts/header.php`) y `T003` (`public/assets/css/style.css`) en paralelo tras o junto con `T001` (`public/index.php`).
- **Phase 2**: `T005` (`models/Routine.php`) y `T006` (`models/RoutineExercise.php`) en paralelo.
- **Phase 3 (US1)**: `T009` (`views/routines/index.php`) y `T010` (`views/routines/create.php`) en paralelo mientras se completa `T008` (`controllers/RoutineController.php`).
- **Phase 5 (US3)**: `T017` (`show.php`), `T018` (`exercise_create.php`) y `T019` (`exercise_edit.php`) en paralelo tras definir contratos.

---

## Parallel Example: User Story 1 & User Story 3

```bash
# Phase 2 en paralelo (modelos independientes):
Task: "T005 [P] Crear modelo base Routine en models/Routine.php"
Task: "T006 [P] Crear modelo base RoutineExercise en models/RoutineExercise.php"

# Phase 3 (US1) vistas en paralelo:
Task: "T009 [P] [US1] Crear vista de listado en views/routines/index.php"
Task: "T010 [P] [US1] Crear vista de creación en views/routines/create.php"

# Phase 5 (US3) vistas en paralelo:
Task: "T017 [P] [US3] Crear vista de detalle en views/routines/show.php"
Task: "T018 [P] [US3] Crear vista de alta de ejercicio en views/routines/exercise_create.php"
Task: "T019 [P] [US3] Crear vista de edición de ejercicio en views/routines/exercise_edit.php"
```

---

## Implementation Strategy

### MVP First (Solo User Story 1)

1. Completar Phase 1 (Setup: `T001`–`T003`).
2. Completar Phase 2 (Foundational: `T004`–`T006`).
3. Completar Phase 3 (US1: `T007`–`T010`).
4. **DETENER y VALIDAR**: Verificar en navegador/escenario A de `quickstart.md` que el menú `"Rutinas"`, el listado inicial y el alta de rutinas con validaciones funcionan end-to-end.

### Incremental Delivery

1. Setup + Foundational -> base lista.
2. Agregar US1 (`T007`–`T010`) -> MVP funcional (consultar y crear rutinas).
3. Agregar US2 (`T011`–`T014`) -> edición y eliminación en cascada.
4. Agregar US3 (`T015`–`T020`) -> detalle y CRUD completo de ejercicios.
5. Agregar US4 (`T021`–`T023`) -> filtrado combinable en listado.
6. Ejecutar Phase 7 (`T024`–`T025`) -> auditoría DevSecOps, PSR-12, PHPStan y validación final.

---

## Notes

- En las tareas de `views/routines/index.php` (`T009` -> `T014` -> `T020` -> `T023`), ejecutar secuencialmente para evitar conflictos sobre el mismo archivo.
- Lo mismo aplica en `models/Routine.php` (`T005` -> `T007` -> `T011` -> `T021`), `models/RoutineExercise.php` (`T006` -> `T015`) y `controllers/RoutineController.php` (`T008` -> `T012` -> `T016` -> `T022`).
- Cada incremento deja el sistema compilable/ejecutable sin rutas rotas ni referencias pendientes.
