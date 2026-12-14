# Implementation Plan: Gestión de Servicios del Gimnasio

**Branch**: `002-gym-services` | **Date**: 2026-12-14 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `/specs/002-gym-services/spec.md`

## Summary

Implementar el **Módulo de Servicios del Gimnasio** sobre la rama aislada `002-gym-services`, manteniendo estrictamente la arquitectura **Cliente-Servidor** y el patrón **MVC** puro. En el **SERVIDOR**, se agregarán en PostgreSQL las tablas `services` (`LOWER(name)` único) y `service_requests` (`ON DELETE RESTRICT` hacia `services` y `ON DELETE CASCADE` hacia `members`), los modelos PDO `Service` y `ServiceRequest`, el controlador `ServiceController` (12 acciones con validación autoritativa, guardias `POST`, preservación de entradas y PRG) y el registro `'service'` en `public/index.php`. En el **CLIENTE**, se añadirán el enlace `"Servicios"` y mensajes de alerta específicos en `views/layouts/header.php`, 6 vistas HTML sanitizadas en `views/services/` y 2 clases de badge en `public/assets/css/style.css`, minimizando cambios en archivos compartidos para un merge limpio en `main`.

## Technical Context

**Language/Version**: PHP >= 7.4 (entorno Docker y CI en PHP 8.1) con HTML5, CSS3 y JavaScript vanilla

**Primary Dependencies**: Extensión nativa `PDO` y `pdo_pgsql` (cero frameworks o librerías externas)

**Storage**: PostgreSQL 12+ (Docker local y CI en PostgreSQL 14) mediante `Database::getInstance()->getConnection()` (`config/database.php`)

**Testing**: `php -l` en contenedor `gimnasio-servidor`, reglas estáticas DevSecOps de `.github/workflows/ci-cd.yml`, PSR-12 / PHPStan nivel 5, ejecución idempotente doble de `database/schema.sql` en `gimnasio-db` y validación E2E en `http://localhost:8082` ([quickstart.md](quickstart.md))

**Target Platform**: Despliegue estándar PHP/PostgreSQL y arquitectura Docker de 2 nodos (`gimnasio-cliente` `10.28.0.10` -> `gimnasio-servidor` `10.28.0.20` -> `gimnasio-db` `10.28.0.21`)

**Project Type**: Aplicación web monolítica Cliente-Servidor con patrón MVC

**Performance Goals**: Consultas de catálogo, filtros y detalle ejecutadas con índices (`idx_services_name_lower`, `idx_services_category_status`, `idx_service_requests_service_id`) y subconsulta única de conteo sin N+1

**Constraints**: Cero `->query()` en modelos/controladores nuevos; sanitización `htmlspecialchars()` en todas las salidas de vistas; sin `required` en formularios de filtro GET; cambios estrictamente aditivos en archivos compartidos para evitar conflictos al fusionar ramas en `main`

**Scale/Scope**: 1 módulo nuevo (2 tablas, 2 modelos, 1 controlador con 12 acciones, 6 vistas, 1 entrada en router y menú)

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principio | Evaluación Pre-Diseño | Evaluación Post-Diseño | Evidencia en el Diseño |
|-----------|-----------------------|------------------------|------------------------|
| **I. Separación Estricta Cliente-Servidor** | PASS | PASS | Vistas en `views/services/` y clases CSS solo presentan datos y capturan formularios; `ServiceController`, `Service`, `ServiceRequest`, `public/index.php` y `database/schema.sql` concentran lógica, validación y persistencia. Todos los archivos llevarán comentarios explícitos `CLIENTE` y `SERVIDOR`. |
| **II. Patrón MVC Puro y Enrutamiento Centralizado** | PASS | PASS | PHP vanilla sin frameworks; entrada única `public/index.php?controller=service&action=...`; modelos acceden vía `Database::getInstance()->getConnection()`; vistas sin SQL ni lógica de negocio; PRG y validación en controlador; enlace en `views/layouts/header.php`. |
| **III. Seguridad por Defecto (DevSecOps)** | PASS | PASS | Consultas en `Service.php` y `ServiceRequest.php` 100% con `prepare()` + `execute()` (cero `->query()`); salidas en `views/services/*.php` con `htmlspecialchars((string) ..., ENT_QUOTES, 'UTF-8')`; guardias `POST`; validación autoritativa en servidor; cero funciones peligrosas ni secretos. |
| **IV. Integridad e Idempotencia de Base de Datos (PostgreSQL)** | PASS | PASS | `database/schema.sql` define `services` y `service_requests` con `CREATE TABLE IF NOT EXISTS`, `PRIMARY KEY`, `FOREIGN KEY` (`ON DELETE RESTRICT` / `ON DELETE CASCADE`), `CHECK`, `NOT NULL`, índice único `LOWER(name)` y semilla idempotente (`INSERT ... SELECT ... WHERE NOT EXISTS`, según [research.md](research.md) y [data-model.md](data-model.md)). |
| **V. Calidad de Código, UI Consistente y Cumplimiento CI/CD** | PASS | PASS | Verificación `php -l`, cumplimiento PSR-12 (`.phpcs.xml`), PHPStan nivel 5 (`phpstan.neon`) y reutilización de `header.php`, `footer.php` y clases de `style.css`. |

## Project Structure

### Documentation (this feature)

```text
specs/002-gym-services/
├── plan.md                      # Este archivo (/speckit-plan)
├── research.md                  # Fase 0: decisiones técnicas y alternativas
├── data-model.md                # Fase 1: esquema PostgreSQL, validaciones y semilla
├── quickstart.md                # Fase 1: guía de verificación E2E y DevSecOps
├── contracts/
│   └── http-routes.md           # Fase 1: contrato HTTP Cliente-Servidor y UI
└── tasks.md                     # Fase 2 (/speckit-tasks - generado)
```

### Source Code (repository root)

```text
database/
└── schema.sql                   # Modificar (aditivo): tablas services, service_requests, índices y semilla idempotente

models/
├── Service.php                  # Crear: acceso PDO a services, unicidad por nombre, conteo/filtros y hasRequests()
└── ServiceRequest.php           # Crear: acceso PDO a service_requests y consultas con JOIN a members

controllers/
└── ServiceController.php        # Crear: 12 acciones CRUD de servicios, detalle, contrataciones, filtros y validación

public/
├── index.php                    # Modificar (aditivo): registrar 'service' => 'ServiceController'
└── assets/
    └── css/
        └── style.css            # Modificar (aditivo): clases .badge-danger y .badge-secondary

views/
├── layouts/
│   └── header.php               # Modificar (aditivo): enlace "Servicios" y alertas service_has_requests/service_unavailable
└── services/
    ├── index.php                # Crear: catálogo de servicios, filtros GET y acciones
    ├── create.php               # Crear: formulario de nuevo servicio
    ├── edit.php                 # Crear: formulario de edición de servicio
    ├── show.php                 # Crear: detalle de servicio e historial de contrataciones
    ├── request_create.php       # Crear: formulario para registrar contratación de miembro
    └── request_edit.php         # Crear: formulario para editar contratación existente
```

**Structure Decision**: Se adopta exactamente la estructura MVC existente en la raíz del repositorio (`database/`, `models/`, `controllers/`, `views/`, `public/`), manteniendo cambios estrictamente aditivos en archivos compartidos para asegurar compatibilidad con `003-access-management` y merges limpios en `main`.

## Complexity Tracking

Ninguna violación constitucional ni excepción técnica requerida.
