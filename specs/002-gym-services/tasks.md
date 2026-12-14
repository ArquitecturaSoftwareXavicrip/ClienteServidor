---

description: "Lista de tareas ordenadas por dependencias para implementar Gestión de Servicios del Gimnasio"
---

# Tasks: Gestión de Servicios del Gimnasio

**Input**: Design documents from `/specs/002-gym-services/`

**Prerequisites**: plan.md (required), spec.md (required), research.md, data-model.md, contracts/http-routes.md, quickstart.md

**Tests**: No se solicitaron pruebas unitarias automatizadas en `spec.md`; las verificaciones de sintaxis, seguridad DevSecOps, esquema PostgreSQL y escenarios E2E se cubren en la Fase 7 (Polish) conforme a `quickstart.md` y la Constitución.

**Organization**: Las tareas están agrupadas por historia de usuario para permitir implementación y verificación independiente por incremento.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Puede ejecutarse en paralelo (archivos distintos, sin dependencias sobre tareas incompletas)
- **[Story]**: Historia de usuario a la que pertenece la tarea (`[US1]`, `[US2]`, `[US3]`, `[US4]`)
- Todas las descripciones incluyen rutas exactas de archivos en el repositorio

## Path Conventions

- Estructura MVC en la raíz del repositorio: `database/`, `models/`, `controllers/`, `views/`, `public/`.

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Integración aditiva mínima del módulo en el router, navegación, alertas y hoja de estilos compartida

- [X] T001 Registrar `'service' => 'ServiceController'` en el mapa `$controllers` manteniendo comentarios `SERVIDOR` y estándar PSR-12 en `public/index.php`
- [X] T002 [P] Agregar enlace de navegación `"Servicios"` (`/index.php?controller=service&action=index`) y los mensajes de error `service_has_requests` y `service_unavailable` en `views/layouts/header.php` según `contracts/http-routes.md`
- [X] T003 [P] Agregar clases de estado `.badge-danger` y `.badge-secondary` reutilizando las variables CSS existentes en `public/assets/css/style.css`

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Esquema de base de datos, datos semilla idempotentes y modelos base necesarios antes de cualquier historia de usuario

**⚠️ CRITICAL**: Ninguna historia de usuario puede comenzar hasta completar esta fase

- [X] T004 Agregar las tablas `services` y `service_requests`, restricciones e índices (`idx_services_name_lower`, `idx_services_category_status`, `idx_service_requests_service_id`, `idx_service_requests_member_id`) y la siembra idempotente inicial (4 servicios y 2 contrataciones) en `database/schema.sql` según `data-model.md` (`services.id`, `services.name`, `services.category`, `services.price`, `services.duration_minutes`, `services.specialist`, `services.description`, `services.status`, `services.created_at`, `service_requests.id`, `service_requests.service_id`, `service_requests.member_id`, `service_requests.service_date`, `service_requests.agreed_amount`, `service_requests.status`, `service_requests.notes`, `service_requests.created_at`)
- [X] T005 [P] Crear modelo base `Service` con constantes de catálogo (`CATEGORIES`, `STATUSES`), conexión Singleton `Database::getInstance()->getConnection()` y consultas preparadas (`getAll()`, `getById()` con subconsulta agregada `request_count` compatible con `GROUP BY` estricto, `nameExists()` y `hasRequests()`) en `models/Service.php` según `data-model.md` (`services.name`, `services.category`, `services.status`)
- [X] T006 [P] Crear modelo base `ServiceRequest` con constante `STATUSES`, conexión Singleton `Database::getInstance()->getConnection()` y consultas preparadas (`getByServiceId()` con `INNER JOIN members`, `getById()`) en `models/ServiceRequest.php` según `data-model.md` (`service_requests.service_id`, `service_requests.member_id`, `service_requests.status`, `service_requests.service_date`)

**Checkpoint**: Base lista — las historias de usuario pueden implementarse en orden de prioridad o en paralelo donde no compartan archivo

---

## Phase 3: User Story 1 - Consultar y crear servicios del catálogo del gimnasio (Priority: P1) 🎯 MVP

**Goal**: Permitir acceder al catálogo `"Servicios"` desde el menú principal, listar los servicios con sus atributos resumidos y registrar nuevos servicios validando unicidad y rangos en el servidor

**Independent Test**: Navegar a `/index.php?controller=service&action=index`, confirmar los 4 servicios semilla, crear un nuevo servicio válido desde `/index.php?controller=service&action=create` verificando su aparición y alerta de éxito; probar nombre duplicado o duración/precio fuera de rango verificando errores por campo y preservación de lo digitado

### Implementation for User Story 1

- [X] T007 [US1] Implementar `Service::create(array $data)` usando prepared statements PDO en `models/Service.php` según `data-model.md` (`services.name`, `services.category`, `services.price`, `services.duration_minutes`, `services.specialist`, `services.description`, `services.status`)
- [X] T008 [US1] Crear `ServiceController` con acciones `index()`, `create()`, `store()` (con guardia `POST` obligatoria) y validación `validateService()` con helper `stringLength()` compatible UTF-8 y verificación de unicidad `Service::nameExists()`, preservando entradas ante error y aplicando PRG a `index&success=created` en `controllers/ServiceController.php` según `contracts/http-routes.md` y `data-model.md` (`services.name`, `services.category`, `services.price`, `services.duration_minutes`, `services.specialist`, `services.description`, `services.status`)
- [X] T009 [P] [US1] Crear vista del catálogo de servicios sanitizada con `htmlspecialchars()` (tabla con columnas resumidas, precio formateado, conteo de contrataciones, badge de estado y botón `"➕ Nuevo Servicio"`) en `views/services/index.php`
- [X] T010 [P] [US1] Crear vista de formulario de alta de servicio sanitizada con mensajes de error por campo y preservación de valores digitados en `views/services/create.php` según `contracts/http-routes.md`

**Checkpoint**: Al terminar esta fase, US1 funciona de forma independiente como MVP navegable y validable

---

## Phase 4: User Story 2 - Editar y eliminar servicios del catálogo (Priority: P2)

**Goal**: Permitir actualizar los datos y disponibilidad de un servicio existente (validando unicidad excluyendo su ID) y eliminar servicios sin contrataciones, bloqueando el borrado de servicios con historial comercial

**Independent Test**: Editar un servicio existente cambiando precio y estado a `"No disponible"`; intentar eliminar un servicio con contrataciones verificando el bloqueo con aviso `service_has_requests`; eliminar un servicio sin contrataciones previa confirmación verificando que desaparece del catálogo

### Implementation for User Story 2

- [X] T011 [US2] Implementar `Service::update(int $id, array $data)` y `Service::delete(int $id)` usando prepared statements PDO en `models/Service.php` según `data-model.md` (`services.id`, `services.name`, `services.category`, `services.price`, `services.duration_minutes`, `services.specialist`, `services.description`, `services.status`)
- [X] T012 [US2] Agregar acciones `edit()`, `update()` (con guardia `POST`, validación excluyendo `$id` en `nameExists()` y preservación de entradas combinando `$_POST` ante error) y `delete()` (verificando existencia y `Service::hasRequests($id)` -> `error=service_has_requests`) en `controllers/ServiceController.php` según `contracts/http-routes.md`
- [X] T013 [P] [US2] Crear vista de formulario de edición de servicio sanitizada (disponibilidad `Disponible`/`No disponible`, errores por campo y preservación de valores ante error) en `views/services/edit.php`
- [X] T014 [US2] Agregar enlaces de acción `"Editar"` y `"Eliminar"` (con diálogo `onclick="return confirm(...)"`) en cada fila de `views/services/index.php`

**Checkpoint**: US1 y US2 operan de manera completa e independiente

---

## Phase 5: User Story 3 - Registrar y gestionar contrataciones de servicios por miembros (Priority: P3)

**Goal**: Permitir abrir el detalle de un servicio para consultar su ficha y contrataciones, registrar nuevas contrataciones solo cuando el servicio esté `Disponible`, editar su estado/fecha/monto/notas y eliminar contrataciones individuales

**Independent Test**: Abrir `/index.php?controller=service&action=show&id={id}` para un servicio `Disponible`, registrar una contratación verificando monto pre-sugerido y aumento de contador, editar su estado a `Completada`, eliminar una contratación individual y comprobar que en un servicio `No disponible` se bloquea el acceso/envío de nuevas contrataciones con aviso `service_unavailable`

### Implementation for User Story 3

- [X] T015 [US3] Implementar `ServiceRequest::create(array $data)`, `ServiceRequest::update(int $id, array $data)` y `ServiceRequest::delete(int $id)` usando prepared statements PDO en `models/ServiceRequest.php` según `data-model.md` (`service_requests.id`, `service_requests.service_id`, `service_requests.member_id`, `service_requests.service_date`, `service_requests.agreed_amount`, `service_requests.status`, `service_requests.notes`)
- [X] T016 [US3] Agregar acciones `show()`, `createRequest()`, `storeRequest()`, `editRequest()`, `updateRequest()` (con guardia `POST` en `storeRequest`/`updateRequest` y bloqueo si el servicio está `'unavailable'` -> `error=service_unavailable`), `deleteRequest()` (con fallback `error=delete_failed`) y validación `validateRequest()` (`DateTime::createFromFormat('Y-m-d', ...)`, `Member::getById()`, montos y estados) en `controllers/ServiceController.php` según `contracts/http-routes.md` y `data-model.md` (`service_requests.member_id`, `service_requests.service_date`, `service_requests.agreed_amount`, `service_requests.status`, `service_requests.notes`)
- [X] T017 [P] [US3] Crear vista de detalle de servicio sanitizada (ficha resumen del servicio, botones `"Volver a Servicios"`, `"Editar Servicio"`, `"Eliminar Servicio"` con `confirm()`, botón `"➕ Registrar Contratación"` condicionado a estado `available`, estado vacío sin contrataciones y tabla ordenada de contrataciones con acciones `"Editar"` / `"Eliminar"`) en `views/services/show.php` según `contracts/http-routes.md`
- [X] T018 [P] [US3] Crear vista de formulario para registrar contratación de un servicio con monto pre-sugerido, errores por campo y preservación de valores en `views/services/request_create.php` según `contracts/http-routes.md`
- [X] T019 [P] [US3] Crear vista de formulario para editar una contratación existente con errores por campo y preservación de valores en `views/services/request_edit.php` según `contracts/http-routes.md`
- [X] T020 [US3] Agregar enlace `"Ver Contrataciones"` hacia `action=show&id=...` en cada fila de `views/services/index.php`

**Checkpoint**: US1, US2 y US3 operan de forma completa e independiente

---

## Phase 6: User Story 4 - Filtrar servicios del catálogo por criterios clave (Priority: P4)

**Goal**: Permitir filtrar el catálogo por categoría, estado (`Disponible`/`No disponible`) y/o búsqueda por texto en nombre o especialista, con acción para limpiar filtros

**Independent Test**: En `/index.php?controller=service&action=index`, aplicar filtros individuales y combinados de categoría, estado y texto parcial, comprobar resultados coincidentes, probar combinación vacía verificando mensaje diferenciado y usar `"Limpiar filtros"` para restaurar el catálogo

### Implementation for User Story 4

- [X] T021 [US4] Extender `Service::getAll(array $filters = [])` con filtrado parametrizado por `category`, `status` y `search` (`ILIKE` seguro sobre `s.name` y `COALESCE(s.specialist, '')`) usando prepared statements PDO en `models/Service.php` según `data-model.md` (`services.category`, `services.status`, `services.name`, `services.specialist`)
- [X] T022 [US4] Actualizar `ServiceController::index()` para normalizar/validar filtros `GET` (`category`, `status`, `search`), consultar `Service::getAll($filters)` y pasar `$filters` y `$hasActiveFilters` a la vista en `controllers/ServiceController.php` según `contracts/http-routes.md`
- [X] T023 [US4] Agregar barra de filtros `GET` (selector de categoría, selector de estado, campo de búsqueda sin atributos `required`, botón `"Filtrar"` y enlace `"Limpiar filtros"`) y estado vacío diferenciado para búsquedas sin resultados en `views/services/index.php`

**Checkpoint**: Todas las historias de usuario (US1–US4) están completas y verificables por separado

---

## Phase 7: Polish & Cross-Cutting Concerns

**Purpose**: Auditoría arquitectónica, seguridad DevSecOps y validación en el entorno Docker de 2 nodos

- [X] T024 Auditar todos los archivos creados y modificados (`database/schema.sql`, `models/Service.php`, `models/ServiceRequest.php`, `controllers/ServiceController.php`, `views/services/*.php`, `views/layouts/header.php`, `public/index.php`, `public/assets/css/style.css`) verificando comentarios `CLIENTE`/`SERVIDOR`, estándar PSR-12, tipado PHPStan nivel 5 y reglas DevSecOps (cero `->query()`, cero `echo.*$` sin `htmlspecialchars`, cero funciones peligrosas)
- [X] T025 Ejecutar las validaciones de `specs/002-gym-services/quickstart.md` sobre el entorno Docker de 2 nodos (`php -l` en `gimnasio-servidor`, doble ejecución idempotente de `database/schema.sql` en `gimnasio-db`, pruebas HTTP end-to-end en `http://localhost:8082/index.php?controller=service&action=index` y verificación grep DevSecOps)

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: Sin dependencias — inicia de inmediato (`T001`–`T003`, con `T002` y `T003` en paralelo).
- **Foundational (Phase 2)**: Depende de Setup o puede ejecutarse junto sin conflicto de archivos — **BLOQUEA** todas las historias de usuario (`T004` primero, luego `T005` y `T006` en paralelo).
- **User Story 1 (Phase 3 - P1 🎯 MVP)**: Depende de `T004` y `T005`.
- **User Story 2 (Phase 4 - P2)**: Depende de `T005`, `T008` y `T009`.
- **User Story 3 (Phase 5 - P3)**: Depende de `T005`, `T006` y `T008`; las vistas `T017`, `T018` y `T019` son paralelas entre sí.
- **User Story 4 (Phase 6 - P4)**: Depende de `T005`, `T008` y `T009`.
- **Polish (Phase 7)**: Depende de todas las fases anteriores (`T024` -> `T025`).

### Parallel Opportunities

- **Phase 1**: `T002` (`views/layouts/header.php`) y `T003` (`public/assets/css/style.css`) en paralelo con `T001` (`public/index.php`).
- **Phase 2**: `T005` (`models/Service.php`) y `T006` (`models/ServiceRequest.php`) en paralelo.
- **Phase 3 (US1)**: `T009` (`views/services/index.php`) y `T010` (`views/services/create.php`) en paralelo.
- **Phase 5 (US3)**: `T017` (`show.php`), `T018` (`request_create.php`) y `T019` (`request_edit.php`) en paralelo.

---

## Implementation Strategy

### MVP First (Solo User Story 1)

1. Completar Phase 1 (`T001`–`T003`) + Phase 2 (`T004`–`T006`).
2. Completar Phase 3 (`T007`–`T010`).
3. **DETENER y VALIDAR**: Verificar en `http://localhost:8082/index.php?controller=service&action=index` el listado inicial y creación con validaciones.

### Incremental Delivery

1. Setup + Foundational -> base lista.
2. US1 (`T007`–`T010`) -> MVP de catálogo y alta.
3. US2 (`T011`–`T014`) -> edición y eliminación protegida por historial.
4. US3 (`T015`–`T020`) -> detalle y gestión completa de contrataciones por miembros.
5. US4 (`T021`–`T023`) -> filtros combinables por categoría, estado y texto.
6. Phase 7 (`T024`–`T025`) -> auditoría DevSecOps y validación en 2 nodos Docker.

---

## Notes

- Ejecutar secuencialmente las tareas que comparten archivo: `views/services/index.php` (`T009` -> `T014` -> `T020` -> `T023`), `models/Service.php` (`T005` -> `T007` -> `T011` -> `T021`), `models/ServiceRequest.php` (`T006` -> `T015`) y `controllers/ServiceController.php` (`T008` -> `T012` -> `T016` -> `T022`).
- Los cambios sobre archivos compartidos (`public/index.php`, `views/layouts/header.php`, `database/schema.sql`, `public/assets/css/style.css`) son estrictamente aditivos para minimizar conflictos al hacer merge con `main` y `003-access-management`.
