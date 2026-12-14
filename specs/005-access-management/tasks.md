---

description: "Lista de tareas ordenadas por dependencias para implementar Gestión de Accesos (Login, Usuarios y Roles)"
---

# Tasks: Gestión de Accesos (Inicio de Sesión, Usuarios y Roles)

**Input**: Design documents from `/specs/005-access-management/`

**Prerequisites**: plan.md (required), spec.md (required), research.md, data-model.md, contracts/http-routes.md, quickstart.md

**Tests**: No se solicitaron pruebas unitarias automatizadas en `spec.md`; las verificaciones de sintaxis, seguridad DevSecOps, esquema PostgreSQL y escenarios E2E se cubren en la Fase 7 (Polish) conforme a `quickstart.md` y la Constitución.

**Organization**: Las tareas están agrupadas por historia de usuario para permitir implementación y verificación independiente por incremento.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Puede ejecutarse en paralelo (archivos distintos, sin dependencias sobre tareas incompletas)
- **[Story]**: Historia de usuario a la que pertenece la tarea (`[US1]`, `[US2]`, `[US3]`, `[US4]`)
- Todas las descripciones incluyen rutas exactas de archivos en el repositorio

## Path Conventions

- Estructura MVC en la raíz del repositorio: `config/`, `database/`, `models/`, `controllers/`, `views/`, `public/`.

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Registro de controladores en el router, alertas globales y estilos base de autenticación y permisos

- [X] T001 Registrar `'auth' => 'AuthController'`, `'user' => 'UserController'` y `'role' => 'RoleController'` en el mapa `$controllers` manteniendo comentarios `SERVIDOR` y estándar PSR-12 en `public/index.php`
- [X] T002 [P] Agregar mensajes globales de éxito/error de sesión, permisos y protecciones (`logged_out`, `auth_required`, `session_inactive`, `forbidden`, `cannot_delete_self`, `last_admin_protected`, `admin_role_protected`, `role_has_users`) en `views/layouts/header.php` según `contracts/http-routes.md`
- [X] T003 [P] Agregar estilos responsivos acotados (`.auth-wrapper`, `.auth-card`, `.user-bar`, `.user-info`, `.permissions-grid`, `.permission-item`, `.badge-danger`, `.badge-secondary`) reutilizando las variables CSS existentes en `public/assets/css/style.css`

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Esquema PostgreSQL, semilla idempotente, modelos base `Role`/`User` y helper central `Auth` requeridos antes de cualquier historia de usuario

**⚠️ CRITICAL**: Ninguna historia de usuario puede comenzar hasta completar esta fase

- [X] T004 Agregar tablas `roles` y `users`, restricciones (`ON DELETE RESTRICT` hacia `roles`), índices (`idx_roles_name_lower`, `idx_users_email_lower`, `idx_users_role_status`) y la siembra idempotente inicial (3 roles y 3 usuarios con hashes bcrypt) en `database/schema.sql` según `data-model.md` (`roles.id`, `roles.name`, `roles.description`, `roles.permissions`, `roles.status`, `roles.created_at`, `users.id`, `users.role_id`, `users.name`, `users.email`, `users.password_hash`, `users.status`, `users.last_login_at`, `users.created_at`)
- [X] T005 [P] Crear modelo base `Role` con constantes (`AVAILABLE_MODULES`, `STATUSES`, `ADMIN_ROLE_NAME`), helpers (`parsePermissions()`, `formatPermissions()`, `isAdminRole()`) y consultas preparadas (`getAll()` con subconsulta `user_count` compatible con `GROUP BY` estricto, `getActive()`, `getById()`, `nameExists()`, `hasUsers()`) en `models/Role.php` según `data-model.md` (`roles.name`, `roles.permissions`, `roles.status`)
- [X] T006 [P] Crear modelo base `User` con constante `STATUSES` y consultas preparadas (`getAll()`, `getById()` con `INNER JOIN roles`, `getByEmail()`, `emailExists()`, `countActiveAdmins()`, `updateLastLogin()`) en `models/User.php` según `data-model.md` (`users.role_id`, `users.email`, `users.password_hash`, `users.status`, `users.last_login_at`)
- [X] T007 Crear helper central `Auth` (`startSession()`, `login()`, `logout()`, `currentUser()` con verificación en vivo en BD, `canAccess()`, `getDefaultAuthorizedController()`, `requireAccess()`) sin credenciales hardcodeadas en `config/Auth.php` según `research.md` y `contracts/http-routes.md`

**Checkpoint**: Base lista — las historias de usuario pueden implementarse secuencialmente o en paralelo según dependencias

---

## Phase 3: User Story 1 - Inicio y cierre de sesión con protección de acceso (Priority: P1) 🎯 MVP

**Goal**: Exigir autenticación previa para cualquier pantalla operativa, validar credenciales de usuarios/roles activos con bcrypt, registrar `last_login_at`, renovar el ID de sesión y permitir cierre de sesión seguro

**Independent Test**: Abrir `/index.php?controller=member&action=index` sin sesión confirmando redirección a `auth&action=login&error=auth_required`; probar credenciales inválidas confirmando preservación del correo y contraseña vacía; iniciar sesión con `admin@gimnasio.com` / `Admin123!` y luego cerrar sesión verificando bloqueo posterior

### Implementation for User Story 1

- [X] T008 [US1] Crear `AuthController` con acciones `login()`, `authenticate()` (guardia `POST`, validación con `password_verify()`, verificación de cuenta y rol activos, `session_regenerate_id(true)`, `updateLastLogin()`) y `logout()` en `controllers/AuthController.php` según `contracts/http-routes.md` y `data-model.md` (`users.email`, `users.password_hash`, `users.status`, `users.last_login_at`, `roles.status`)
- [X] T009 [P] [US1] Crear vista de inicio de sesión sanitizada con `htmlspecialchars()` (preservación de correo ante error, nunca contraseña, errores por campo y aviso global) en `views/auth/login.php` según `contracts/http-routes.md`
- [X] T010 [US1] Integrar la verificación de sesión activa (`Auth::requireAccess($controllerName, $controllers)`) en `public/index.php` para redirigir peticiones no autenticadas (o de cuentas/roles desactivados) hacia `auth&action=login`

**Checkpoint**: Al terminar esta fase, todo el sistema queda protegido por login/logout como MVP funcional

---

## Phase 4: User Story 2 - Control de acceso basado en roles y navegación adaptada (Priority: P2)

**Goal**: Adaptar la barra de navegación según los permisos del rol en sesión y los módulos activos, mostrar nombre/rol del usuario y bloquear en servidor el acceso directo a módulos no permitidos

**Independent Test**: Iniciar sesión con `entrenador@gimnasio.com` (`Entrenador`) y `recepcion@gimnasio.com` (`Recepcionista`) comprobando distintos enlaces visibles en el menú, probar navegación directa por URL a módulos prohibidos (`user`, `role`, `payment` para Entrenador) verificando redirección con `error=forbidden`, y confirmar acceso total para `Administrador`

### Implementation for User Story 2

- [X] T011 [US2] Completar la verificación de permisos por controlador (`Auth::canAccess()` con acceso total garantizado para `Administrador` y redirección `error=forbidden` al primer módulo autorizado) en `config/Auth.php` según `contracts/http-routes.md` y `data-model.md` (`roles.permissions`, `roles.name`)
- [X] T012 [US2] Actualizar `views/layouts/header.php` para mostrar la barra de usuario autenticado (nombre completo, rol, botón `"Cerrar sesión"`) y renderizar dinámicamente en `<nav class="nav">` solo los enlaces permitidos por `Auth::canAccess()` y presentes en `$controllers` (ocultando el menú en `auth&action=login`)

**Checkpoint**: US1 y US2 operan juntos aplicando autenticación y autorización RBAC en vivo

---

## Phase 5: User Story 3 - Gestión de usuarios del sistema (Priority: P3)

**Goal**: Permitir al `Administrador` listar, crear, editar (con cambio opcional de contraseña conservando el hash existente si se deja vacía) y eliminar usuarios con protecciones contra auto-eliminación, auto-desactivación y pérdida del último `Administrador` activo

**Independent Test**: Como `Administrador`, entrar a `"Usuarios"`, crear un usuario nuevo e iniciar sesión con él, editarlo sin llenar contraseña verificando que conserva la anterior, intentar auto-eliminarse o auto-desactivarse (`cannot_delete_self`) e intentar dejar el sistema sin administradores activos (`last_admin_protected`)

### Implementation for User Story 3

- [X] T013 [US3] Implementar `User::create(array $data)`, `User::update(int $id, array $data)` (actualizando `password_hash` solo cuando se provee uno nuevo) y `User::delete(int $id)` mediante prepared statements PDO en `models/User.php` según `data-model.md` (`users.id`, `users.role_id`, `users.name`, `users.email`, `users.password_hash`, `users.status`)
- [X] T014 [US3] Crear `UserController` con acciones `index()`, `create()`, `store()`, `edit()`, `update()`, `delete()`, guardias `POST`, helper `stringLength()`, validación `validateUser()` y protecciones (`cannot_delete_self`, auto-desactivación, `last_admin_protected`) en `controllers/UserController.php` según `contracts/http-routes.md` y `data-model.md` (`users.name`, `users.email`, `users.password_hash`, `users.role_id`, `users.status`)
- [X] T015 [P] [US3] Crear vista de listado de usuarios sanitizada con `htmlspecialchars()` (ID, nombre, correo, rol, estado, último acceso y acciones `"Editar"` / `"Eliminar"` con `confirm()`) en `views/users/index.php`
- [X] T016 [P] [US3] Crear vista de formulario de alta de usuario sanitizada (sin pre-rellenar contraseñas, preservando nombre/correo/rol/estado ante error) en `views/users/create.php` según `contracts/http-routes.md`
- [X] T017 [P] [US3] Crear vista de formulario de edición de usuario sanitizada (campos de nueva contraseña opcionales, preservación de entradas no sensibles ante error) en `views/users/edit.php` según `contracts/http-routes.md`

**Checkpoint**: US1, US2 y US3 operan de forma completa e independiente

---

## Phase 6: User Story 4 - Gestión de roles con permisos por módulo y filtrado de usuarios (Priority: P4)

**Goal**: Permitir al `Administrador` listar, crear, editar y eliminar roles con permisos por módulo (protegiendo al rol `Administrador` y roles con usuarios asignados), además de filtrar la lista de usuarios por rol, estado y búsqueda de texto

**Independent Test**: Como `Administrador`, abrir `"Roles"`, intentar borrar/desactivar `Administrador` (`admin_role_protected`) e intentar borrar un rol con usuarios (`role_has_users`), crear un rol nuevo con permisos reducidos, asignarlo a un usuario comprobando efecto inmediato en su menú/permisos, y filtrar `"Usuarios"` por rol, estado y texto

### Implementation for User Story 4

- [X] T018 [US4] Implementar `Role::create(array $data)`, `Role::update(int $id, array $data)` y `Role::delete(int $id)` mediante prepared statements PDO en `models/Role.php` según `data-model.md` (`roles.id`, `roles.name`, `roles.description`, `roles.permissions`, `roles.status`)
- [X] T019 [US4] Crear `RoleController` con acciones `index()`, `create()`, `store()`, `edit()`, `update()`, `delete()`, guardias `POST`, validación `validateRole()` (protegiendo nombre/estado del rol `Administrador`) y bloqueo de borrado (`admin_role_protected`, `role_has_users`) en `controllers/RoleController.php` según `contracts/http-routes.md` y `data-model.md` (`roles.name`, `roles.description`, `roles.permissions`, `roles.status`)
- [X] T020 [P] [US4] Crear vista de listado de roles sanitizada con `htmlspecialchars()` (ID, nombre, descripción, módulos habilitados, usuarios asignados, estado y acciones `"Editar"` / `"Eliminar"` con `confirm()`) en `views/roles/index.php`
- [X] T021 [P] [US4] Crear vista de formulario de creación de rol sanitizada (selector múltiple de módulos `Role::AVAILABLE_MODULES`, errores por campo y valores preservados) en `views/roles/create.php` según `contracts/http-routes.md`
- [X] T022 [P] [US4] Crear vista de formulario de edición de rol sanitizada (checkboxes de módulos pre-marcados y protección visual para `Administrador`) en `views/roles/edit.php` según `contracts/http-routes.md`
- [X] T023 [US4] Extender `User::getAll(array $filters = [])` con filtros parametrizados (`role_id`, `status`, `search` `ILIKE` sobre `u.name` y `u.email`) en `models/User.php` según `data-model.md` (`users.role_id`, `users.status`, `users.name`, `users.email`)
- [X] T024 [US4] Actualizar `UserController::index()` para normalizar filtros `GET` (`role_id`, `status`, `search`) y enviar `$roles`, `$filters` y `$hasActiveFilters` a la vista en `controllers/UserController.php`
- [X] T025 [US4] Agregar barra de filtros `GET` (rol, estado, búsqueda sin `required`, `"Filtrar"` y `"Limpiar filtros"`) y estado vacío diferenciado en `views/users/index.php`

**Checkpoint**: Todas las historias de usuario (US1–US4) están completas y verificables por separado

---

## Phase 7: Polish & Cross-Cutting Concerns

**Purpose**: Auditoría arquitectónica, seguridad DevSecOps y validación integral en el entorno Docker de 2 nodos

- [X] T026 Auditar todos los archivos creados y modificados (`database/schema.sql`, `config/Auth.php`, `models/Role.php`, `models/User.php`, `controllers/AuthController.php`, `controllers/UserController.php`, `controllers/RoleController.php`, `views/auth/*.php`, `views/users/*.php`, `views/roles/*.php`, `views/layouts/header.php`, `public/index.php`, `public/assets/css/style.css`) verificando comentarios `CLIENTE`/`SERVIDOR`, PSR-12, PHPStan nivel 5 y reglas DevSecOps de `ci-cd.yml` y `security.yml`
- [X] T027 Ejecutar las validaciones de `specs/005-access-management/quickstart.md` sobre el entorno Docker de 2 nodos (`php -l` en `gimnasio-servidor`, doble ejecución idempotente de `database/schema.sql` en `gimnasio-db`, y pruebas HTTP E2E en `http://localhost:8082` para protección sin sesión, login/logout, RBAC por rol, CRUD usuarios/roles y protecciones administrativas)

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: Sin dependencias — inicia de inmediato (`T001`–`T003`, con `T002` y `T003` en paralelo).
- **Foundational (Phase 2)**: Depende de Setup o puede ejecutarse en paralelo sin conflicto de archivos — **BLOQUEA** todas las historias (`T004` primero, luego `T005` y `T006` en paralelo, luego `T007`).
- **User Story 1 (Phase 3 - P1 🎯 MVP)**: Depende de Phase 2 (`T004`–`T007`); `T008` y `T009` pueden ir en paralelo antes de integrar `T010` en `public/index.php`.
- **User Story 2 (Phase 4 - P2)**: Depende de `T007` y `T010`.
- **User Story 3 (Phase 5 - P3)**: Depende de `T006`, `T007` y `T011`; vistas `T015`–`T017` en paralelo.
- **User Story 4 (Phase 6 - P4)**: Depende de `T005`, `T007`, `T011` y `T014`/`T015` (para filtros de usuarios); vistas `T020`–`T022` en paralelo.
- **Polish (Phase 7)**: Depende de todas las fases anteriores (`T026` -> `T027`).

### Parallel Opportunities

- **Phase 1**: `T002` y `T003` en paralelo con `T001`.
- **Phase 2**: `T005` (`models/Role.php`) y `T006` (`models/User.php`) en paralelo.
- **Phase 3 (US1)**: `T008` (`AuthController.php`) y `T009` (`views/auth/login.php`) en paralelo.
- **Phase 5 (US3)**: `T015`, `T016`, `T017` (vistas de usuarios) en paralelo.
- **Phase 6 (US4)**: `T020`, `T021`, `T022` (vistas de roles) en paralelo.

---

## Implementation Strategy

### MVP First (Solo User Story 1)

1. Completar Phase 1 (`T001`–`T003`) + Phase 2 (`T004`–`T007`).
2. Completar Phase 3 (`T008`–`T010`).
3. **DETENER y VALIDAR**: Verificar en `http://localhost:8082/index.php` la redirección sin sesión y el ciclo login/logout.

### Incremental Delivery

1. Setup + Foundational -> base lista.
2. US1 (`T008`–`T010`) -> login/logout y protección global.
3. US2 (`T011`–`T012`) -> autorización RBAC por módulo y menú dinámico.
4. US3 (`T013`–`T017`) -> gestión de usuarios con protecciones de Administrador.
5. US4 (`T018`–`T025`) -> gestión de roles y filtros de usuarios.
6. Phase 7 (`T026`–`T027`) -> auditoría DevSecOps y validación en 2 nodos Docker.

---

## Notes

- Ejecutar secuencialmente tareas que comparten archivo: `models/User.php` (`T006` -> `T013` -> `T023`), `models/Role.php` (`T005` -> `T018`), `controllers/UserController.php` (`T014` -> `T024`), `views/users/index.php` (`T015` -> `T025`), `config/Auth.php` (`T007` -> `T011`), `public/index.php` (`T001` -> `T010`), `views/layouts/header.php` (`T002` -> `T012`).
- Mantener la navegación adaptable a `$controllers` evita acoplar `005-access-management` con ramas aún no fusionadas en `main`.
