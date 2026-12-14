# Investigación Técnica y Decisiones de Diseño: Gestión de Accesos (Login, Usuarios y Roles)

**Feature**: `005-access-management` | **Branch**: `005-access-management` | **Fecha**: 2026-12-14 | **Especificación**: [spec.md](spec.md)

Este documento consolida las decisiones técnicas y de seguridad para implementar **Gestión de Accesos (Inicio de Sesión, Usuarios y Roles)** respetando la arquitectura **Cliente-Servidor**, el patrón **MVC** puro, las reglas **DevSecOps** de [constitution.md](../../.specify/memory/constitution.md) y la compatibilidad con el merge paralelo de otras ramas en `main`.

---

## 1. Helper Central `config/Auth.php`, Tres Controladores y Dos Modelos PDO

- **Decision**: Incorporar `config/Auth.php` (clase `Auth` para gestión de sesión y autorización RBAC aprovechando el autoloader de `public/index.php`), dos modelos PDO (`models/Role.php` y `models/User.php`) y tres controladores cohesivos (`controllers/AuthController.php`, `controllers/UserController.php`, `controllers/RoleController.php`).
- **Rationale**: Separa limpiamente la autenticación (`auth`), la administración de usuarios (`user`) y la administración de roles (`role`), reutilizando la autocarga existente (`config/`, `models/`, `controllers/`) sin añadir frameworks ni modificar el autoloader.
- **Alternatives considered**:
  - *Un único controlador monolítico para login, usuarios y roles*: Descartado porque mezclaría endpoints públicos (`login`/`authenticate`) con pantallas administrativas y complicaría la legibilidad MVC.

## 2. Sesiones PHP Seguras y Verificación en Vivo contra Base de Datos

- **Decision**: Configurar sesiones PHP nativas en `Auth::startSession()` con cookies `httponly` y `samesite=Lax`, renovar el ID tras autenticar (`session_regenerate_id(true)`) y consultar en vivo al usuario y su rol en `Auth::currentUser()` (cacheado por petición HTTP mediante propiedad estática en memoria).
- **Rationale**: Cumple `FR-004`, `FR-005`, `FR-008` y `SC-006`: si un `Administrador` desactiva un usuario, desactiva su rol o modifica sus permisos, el cambio aplica inmediatamente en la siguiente petición sin esperar al cierre manual de sesión.
- **Alternatives considered**:
  - *Guardar permisos únicamente dentro de `$_SESSION` al iniciar sesión*: Descartado porque no reflejaría en vivo cambios de estado o permisos realizados por otro administrador (`Edge Case` y `SC-006`).

## 3. Hash Irreversible de Contraseñas y Regla de `security.yml`

- **Decision**: Almacenar contraseñas exclusivamente con `password_hash($plain, PASSWORD_DEFAULT)` y validarlas con `password_verify($plain, $hash)`. En `AuthController::authenticate()`, verificar la existencia de usuario y `password_verify` antes de distinguir cuenta/rol inactivo (o devolver mensaje genérico para contraseña incorrecta). Además, en `config/Auth.php` evitar cualquier literal o variable que dispare la regla `password.*=.*['"]` de `.github/workflows/security.yml` (línea 58).
- **Rationale**: Garantiza `SC-005` (cero contraseñas en texto plano) y mantiene en verde tanto `ci-cd.yml` como `security.yml`.
- **Alternatives considered**:
  - *SHA-256 sin salt o texto plano*: Descartado por inseguridad criptográfica.

## 4. Modelo de Permisos Extensible por Módulo y Tolerante a Merges en `main`

- **Decision**: Definir en `models/Role.php` la constante `AVAILABLE_MODULES` con los módulos conocidos (`member`, `class`, `payment`, `routine`, `service`, `user`, `role`) y persistir `roles.permissions` como lista CSV normalizada y ordenada (ej. `'member,class,routine,service'`).
  - `Auth::canAccess($user, $controllerName)` devuelve `true` automáticamente si el rol es `Administrador` (`Role::isAdminRole()`), permitiendo acceso total a módulos presentes y futuros sin editar BD tras cada merge.
  - En `views/layouts/header.php`, solo se muestran en el menú los módulos donde `isset($controllers[$key])` **y** `Auth::canAccess($currentUser, $key)` sean verdaderos.
- **Rationale**: Cumple el supuesto de aislamiento de rama: en `005-access-management` (donde aún no está mergeado `service`), el menú no muestra enlaces rotos hacia módulos ausentes, y en cuanto se haga merge con `002-gym-services` o módulos de otros colaboradores, todo se habilita automáticamente.
- **Alternatives considered**:
  - *Tabla intermedia `role_permissions` N:M*: Descartada en v1 por sobreingeniería frente a un catálogo cerrado de módulos donde el rol `Administrador` tiene acceso implícito total y el formato CSV normalizado es simple, auditable y sin JOINs extra.

## 5. Protecciones Administrativas (`FR-011`, `FR-013`, `SC-004`)

- **Decision**:
  - En PostgreSQL: `users.role_id REFERENCES roles(id) ON DELETE RESTRICT` impide borrar roles con usuarios asignados.
  - En `UserController`: impedir auto-eliminación y auto-desactivación (`cannot_delete_self` / error de estado en sesión), e impedir eliminar, desactivar o cambiar de rol al último usuario `Administrador` activo (`User::countActiveAdmins($excludeId)`).
  - En `RoleController`: impedir eliminar o desactivar el rol `Administrador` (`admin_role_protected`), e impedir eliminar cualquier rol con usuarios (`Role::hasUsers($id)` -> `role_has_users`).
- **Rationale**: Bloquea por diseño cualquier escenario que deje al sistema sin administrador operativo.
- **Alternatives considered**:
  - *Validación solo en cliente (JS)*: Descartada por inseguridad (Principio III).

## 6. Unicidad Insensible a Mayúsculas y Agregación Estricta en PostgreSQL

- **Decision**:
  - Crear `idx_roles_name_lower` (`UNIQUE` sobre `LOWER(name)`) e `idx_users_email_lower` (`UNIQUE` sobre `LOWER(email)`), reforzados por `Role::nameExists()` y `User::emailExists()`.
  - Calcular `user_count` en `Role::getAll()` mediante subconsulta agregada `(SELECT role_id, COUNT(*) AS user_count FROM users GROUP BY role_id)` para cumplir `GROUP BY` estricto en PostgreSQL (`SQLSTATE[42803]`).
  - Usar helper `stringLength()` con fallback `strlen()` y `filter_var($email, FILTER_VALIDATE_EMAIL)` para validaciones.
- **Rationale**: Consistente con el resto de módulos (`001` y `002`) y libre de errores en PostgreSQL 14.

## 7. Cumplimiento DevSecOps, PSR-12 y PHPStan Nivel 5

- **Decision**: Cero `->query()` en `Role.php`, `User.php`, `AuthController.php`, `UserController.php`, `RoleController.php` y `Auth.php`; sanitización del 100% de variables renderizadas en `views/auth/`, `views/users/` y `views/roles/` con `htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8')`; guardias `POST` en acciones mutadoras; preservación de entradas (excepto contraseñas); y comentarios `CLIENTE`/`SERVIDOR`.
- **Rationale**: Cumplimiento integral de los Principios I–V y de `.github/workflows/ci-cd.yml` + `security.yml`.
- **Alternatives considered**: Ninguna.
