# Implementation Plan: Gestión de Rutinas de Ejercicios

**Branch**: `001-exercise-routines` | **Date**: 2026-12-12 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `/specs/001-exercise-routines/spec.md`

## Summary

Implementar el módulo **"Gestión de Rutinas de Ejercicios"** dentro de la aplicación web PHP de gestión de gimnasio manteniendo estrictamente la arquitectura **Cliente-Servidor** y el patrón **MVC** puro. En el **SERVIDOR**, se agregarán las tablas `routines` y `routine_exercises` en PostgreSQL (`ON DELETE SET NULL` hacia `members` y `ON DELETE CASCADE` hacia `routine_exercises`), los modelos PDO `Routine` y `RoutineExercise`, el controlador `RoutineController` con validación autoritativa y redirecciones PRG, y el registro `'routine'` en `public/index.php`. En el **CLIENTE**, se añadirán el enlace `"Rutinas"` en `views/layouts/header.php`, las vistas HTML sanitizadas en `views/routines/` (listado con filtros GET, alta, edición, detalle con ejercicios y formularios de ejercicio) y estilos responsivos acotados en `public/assets/css/style.css`.

## Technical Context

**Language/Version**: PHP >= 7.4 (objetivo CI: PHP 8.1) con HTML5, CSS3 y JavaScript vanilla

**Primary Dependencies**: Extensión nativa `PDO` y `pdo_pgsql` (sin frameworks PHP ni librerías CSS/JS externas)

**Storage**: PostgreSQL 12+ (CI en PostgreSQL 14) mediante `Database::getInstance()->getConnection()` (`config/database.php`)

**Testing**: Validación de sintaxis (`php -l`), PSR-12 (`phpcs`), análisis estático nivel 5 (`phpstan`), reglas estáticas de seguridad de `.github/workflows/ci-cd.yml`, validación idempotente de `database/schema.sql` y escenarios E2E manuales definidos en [quickstart.md](quickstart.md) (nota: el entorno local actual carece de `php`, `psql` y `composer`, por lo que la ejecución dinámica se realizará en entorno PHP+PostgreSQL o pipeline CI)

**Target Platform**: Servidor web (PHP built-in / Apache / Nginx + PHP-FPM) en Linux, macOS o Windows; compatible con despliegue en un nodo y en dos nodos (`DESPLIEGUE_DOS_NODOS.md`)

**Project Type**: Aplicación web monolítica Cliente-Servidor con patrón MVC

**Performance Goals**: Renderizado de listados, filtros y vistas de detalle con consultas indexadas en un único viaje por entidad sin problemas N+1

**Constraints**: Cero `->query()` en modelos/controladores nuevos; sanitización obligatoria con `htmlspecialchars()` en todas las salidas de vistas; compatibilidad con `public/assets/js/main.js` (sin `required` en formularios de filtro GET); `schema.sql` 100% idempotente

**Scale/Scope**: 1 módulo nuevo integrado en el sistema existente (2 tablas, 2 modelos, 1 controlador con 12 acciones, 6 vistas, 1 entrada en router y menú)

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principio | Evaluación Pre-Diseño | Evaluación Post-Diseño | Evidencia en el Diseño |
|-----------|-----------------------|------------------------|------------------------|
| **I. Separación Estricta Cliente-Servidor** | PASS | PASS | Vistas en `views/routines/` y estilos en `public/assets/css/style.css` solo presentan datos y capturan formularios; `RoutineController`, `Routine`, `RoutineExercise`, `public/index.php` y `database/schema.sql` concentran lógica, validación y persistencia. Todos los archivos llevarán comentarios explícitos `CLIENTE` y `SERVIDOR`. |
| **II. Patrón MVC Puro y Enrutamiento Centralizado** | PASS | PASS | PHP vanilla sin frameworks; entrada única por `public/index.php?controller=routine&action=...`; modelos usan exclusivamente `Database::getInstance()->getConnection()`; vistas sin SQL ni lógica de negocio; PRG y `validateRoutine()`/`validateExercise()` en controlador; enlace en `views/layouts/header.php`. |
| **III. Seguridad por Defecto (DevSecOps)** | PASS | PASS | Todas las consultas en `Routine.php` y `RoutineExercise.php` usan `prepare()` + `execute()` (cero `->query()`); salidas en `views/routines/*.php` usan `htmlspecialchars((string) ..., ENT_QUOTES, 'UTF-8')`; validación completa en servidor; cero funciones peligrosas ni secretos hardcodeados. |
| **IV. Integridad e Idempotencia de Base de Datos (PostgreSQL)** | PASS | PASS | `database/schema.sql` define `routines` y `routine_exercises` con `CREATE TABLE IF NOT EXISTS`, `PRIMARY KEY`, `FOREIGN KEY` (`ON DELETE SET NULL` / `ON DELETE CASCADE`), `CHECK`, `NOT NULL` y siembra idempotente mediante `INSERT ... SELECT ... WHERE NOT EXISTS` (evitando restringir `routines.name` con `UNIQUE`, según [research.md](research.md) §3). |
| **V. Calidad de Código, UI Consistente y Cumplimiento CI/CD** | PASS | PASS | Cumplimiento de `php -l`, PSR-12 (`.phpcs.xml`), PHPStan nivel 5 (`phpstan.neon`) y reutilización de `header.php`, `footer.php` y `style.css` con estilos responsivos consistentes. |

## Project Structure

### Documentation (this feature)

```text
specs/001-exercise-routines/
├── plan.md                      # Este archivo (/speckit-plan)
├── research.md                  # Fase 0: decisiones técnicas y alternativas
├── data-model.md                # Fase 1: esquema PostgreSQL, validaciones y semilla
├── quickstart.md                # Fase 1: guía de verificación E2E y gates CI/CD
├── contracts/
│   └── http-routes.md           # Fase 1: contrato HTTP Cliente-Servidor y UI
└── tasks.md                     # Fase 2 (/speckit-tasks - generado)
```

### Source Code (repository root)

```text
database/
└── schema.sql                   # Modificar: tablas routines, routine_exercises, índices y semilla idempotente

models/
├── Routine.php                  # Crear: acceso PDO a routines y conteo/filtros
└── RoutineExercise.php          # Crear: acceso PDO a routine_exercises ordenado por secuencia

controllers/
└── RoutineController.php        # Crear: acciones CRUD de rutinas, detalle, ejercicios, filtros y validación

public/
├── index.php                    # Modificar: registrar 'routine' => 'RoutineController'
└── assets/
    └── css/
        └── style.css            # Modificar: estilos acotados para filtros y resumen de detalle

views/
├── layouts/
│   └── header.php               # Modificar: agregar enlace de navegación "Rutinas"
└── routines/
    ├── index.php                # Crear: listado de rutinas, filtros GET y acciones
    ├── create.php               # Crear: formulario de nueva rutina
    ├── edit.php                 # Crear: formulario de edición de rutina
    ├── show.php                 # Crear: detalle de rutina y tabla ordenada de ejercicios
    ├── exercise_create.php      # Crear: formulario para agregar ejercicio a una rutina
    └── exercise_edit.php        # Crear: formulario para editar ejercicio de una rutina
```

**Structure Decision**: Se adopta exactamente la estructura MVC existente en la raíz del repositorio (`database/`, `models/`, `controllers/`, `views/`, `public/`) sin crear directorios raíz nuevos ni capas adicionales, garantizando integración directa con el autoloader de `public/index.php` y las rutas configuradas en `.phpcs.xml` y `phpstan.neon`.

## Complexity Tracking

Ninguna violación constitucional ni excepción técnica requerida. Todos los requisitos de [spec.md](spec.md) se resuelven dentro de las convenciones nativas del proyecto.
