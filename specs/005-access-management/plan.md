# Implementation Plan: Gestión de Accesos (Inicio de Sesión, Usuarios y Roles)

**Branch**: `005-access-management` | **Date**: 2026-12-14 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `/specs/005-access-management/spec.md`

## Summary

Implementar el **Módulo Gestiona Accesos (Login, Usuarios y Roles)** sobre la rama aislada `005-access-management`, manteniendo estrictamente la arquitectura **Cliente-Servidor** y el patrón **MVC** puro. En el **SERVIDOR**, se incorporarán en PostgreSQL las tablas `roles` y `users` (`ON DELETE RESTRICT`, índices únicos `LOWER(...)`, semilla idempotente con hashes bcrypt), los modelos PDO `Role` y `User`, el guardián central de sesión y permisos `config/Auth.php`, los controladores `AuthController`, `UserController` y `RoleController` con protecciones administrativas y el middleware de acceso en `public/index.php`. En el **CLIENTE**, se adaptará `views/layouts/header.php` para mostrar el usuario autenticado, `"Cerrar sesión"` y el menú filtrado por rol y módulos activos, junto con las vistas sanitizadas en `views/auth/`, `views/users/` y `views/roles/`.

## Technical Context

**Language/Version**: PHP >= 7.4 (entorno Docker y CI en PHP 8.1) con HTML5, CSS3 y JavaScript vanilla

**Primary Dependencies**: Extensiones nativas `PDO`, `pdo_pgsql` y funciones nativas de sesión y `password_hash`/`password_verify` (sin librerías externas)

**Storage**: PostgreSQL 12+ (Docker local y CI en PostgreSQL 14) mediante `Database::getInstance()->getConnection()` (`config/database.php`)

**Testing**: `php -l` en `gimnasio-servidor`, reglas estáticas de `.github/workflows/ci-cd.yml` y `.github/workflows/security.yml`, PSR-12 / PHPStan nivel 5, ejecución idempotente doble de `database/schema.sql` en `gimnasio-db` y pruebas HTTP E2E en `http://localhost:8082` ([quickstart.md](quickstart.md))

**Target Platform**: Despliegue estándar PHP/PostgreSQL y arquitectura Docker de 2 nodos (`gimnasio-cliente` `10.28.0.10` -> `gimnasio-servidor` `10.28.0.20` -> `gimnasio-db` `10.28.0.21`)

**Project Type**: Aplicación web monolítica Cliente-Servidor con patrón MVC

**Performance Goals**: Verificación en vivo de sesión/rol/permisos en 1 consulta PDO indexada por petición sin consultas N+1

**Constraints**: Cero `->query()` en modelos/controladores/helpers nuevos; sanitización `htmlspecialchars()` en todas las salidas de vistas; cero credenciales hardcodeadas en `config/`; navegación adaptable a módulos registrados en `$controllers` para permitir merges limpios con `002-gym-services` y ramas de otros colaboradores

**Scale/Scope**: 1 módulo transversal de seguridad (2 tablas, 1 helper `Auth`, 2 modelos, 3 controladores, 7 vistas, integración central en router y header)

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principio | Evaluación Pre-Diseño | Evaluación Post-Diseño | Evidencia en el Diseño |
|-----------|-----------------------|------------------------|------------------------|
| **I. Separación Estricta Cliente-Servidor** | PASS | PASS | Las vistas (`views/auth/`, `views/users/`, `views/roles/`, `header.php`) y estilos (`style.css`) solo presentan formularios, menús y alertas; `config/Auth.php`, `public/index.php`, `AuthController`, `UserController`, `RoleController`, `User`, `Role` y `database/schema.sql` ejecutan sesiones, verificación bcrypt, RBAC y persistencia en el SERVIDOR con comentarios explícitos `CLIENTE`/`SERVIDOR`. |
| **II. Patrón MVC Puro y Enrutamiento Centralizado** | PASS | PASS | PHP vanilla sin frameworks; entrada única `public/index.php?controller=...&action=...`; modelos acceden únicamente vía `Database::getInstance()->getConnection()`; vistas sin SQL ni lógica de negocio; PRG y validación en controladores; menú dinámico en `views/layouts/header.php`. |
| **III. Seguridad por Defecto (DevSecOps)** | PASS | PASS | Consultas 100% con `prepare()` + `execute()` (cero `->query()`); salidas con `htmlspecialchars((string) ..., ENT_QUOTES, 'UTF-8')`; `password_hash`/`password_verify` + `session_regenerate_id(true)`; guardias `POST`; cero funciones peligrosas; sin credenciales hardcodeadas en `config/` (`security.yml`). |
| **IV. Integridad e Idempotencia de Base de Datos (PostgreSQL)** | PASS | PASS | `database/schema.sql` define `roles` y `users` con `CREATE TABLE IF NOT EXISTS`, `PRIMARY KEY`, `FOREIGN KEY (role_id) ON DELETE RESTRICT`, `CHECK`, índices únicos `LOWER(...)` y semilla idempotente (`INSERT ... SELECT ... WHERE NOT EXISTS`). |
| **V. Calidad de Código, UI Consistente y Cumplimiento CI/CD** | PASS | PASS | Verificación `php -l`, cumplimiento PSR-12 (`.phpcs.xml`), PHPStan nivel 5 (`phpstan.neon`) y reutilización de `header.php`, `footer.php` y clases de `style.css`. |

## Project Structure

### Documentation (this feature)

```text
specs/005-access-management/
├── plan.md                      # Este archivo (/speckit-plan)
├── research.md                  # Fase 0: decisiones de sesión, RBAC y seguridad
├── data-model.md                # Fase 1: esquema PostgreSQL, validaciones y semilla
├── quickstart.md                # Fase 1: escenarios E2E y gates DevSecOps
├── contracts/
│   └── http-routes.md           # Fase 1: contrato HTTP de Auth, Usuarios y Roles
└── tasks.md                     # Fase 2 (/speckit-tasks - generado)
```

### Source Code (repository root)

```text
database/
└── schema.sql                   # Modificar (aditivo): tablas roles, users, índices y semilla idempotente

config/
└── Auth.php                     # Crear: gestión de sesiones PHP, usuario actual en vivo y autorización RBAC

models/
├── Role.php                     # Crear: acceso PDO a roles, catálogo de módulos y conteo de usuarios
└── User.php                     # Crear: acceso PDO a users, filtros, conteo de admins activos y last_login_at

controllers/
├── AuthController.php           # Crear: login, authenticate (password_verify + regenerate_id) y logout
├── UserController.php           # Crear: CRUD de usuarios con filtros y protecciones administrativas
└── RoleController.php           # Crear: CRUD de roles con permisos por módulo y protecciones

public/
├── index.php                    # Modificar: registrar auth/user/role y aplicar Auth::requireAccess()
└── assets/
    └── css/
        └── style.css            # Modificar (aditivo): estilos de login, user-bar, permisos y badges

views/
├── layouts/
│   └── header.php               # Modificar: barra de usuario autenticado, menú dinámico por rol y alertas
├── auth/
│   └── login.php                # Crear: pantalla de inicio de sesión
├── users/
│   ├── index.php                # Crear: listado y filtros GET de usuarios
│   ├── create.php               # Crear: formulario de alta de usuario
│   └── edit.php                 # Crear: formulario de edición de usuario
└── roles/
    ├── index.php                # Crear: listado de roles con conteo de permisos y usuarios
    ├── create.php               # Crear: formulario de alta de rol con selector de módulos
    └── edit.php                 # Crear: formulario de edición de rol con selector de módulos
```

**Structure Decision**: Se mantiene la arquitectura MVC en la raíz del repositorio aprovechando la autocarga de `config/`, `models/` y `controllers/` en `public/index.php`.

## Complexity Tracking

Ninguna violación constitucional ni excepción técnica requerida.
