# Implementation Plan: Gestión de Casilleros

**Branch**: `003-gestion-casilleros` | **Date**: 2026-12-14 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `/specs/003-gestion-casilleros/spec.md`

## Summary

Implementar el módulo **"Gestión de Casilleros"** manteniendo la arquitectura **Cliente-Servidor** y el patrón **MVC** puro. En el **SERVIDOR**: tabla `lockers` en PostgreSQL con `CHECK` de coherencia estado/miembro/fecha, índices únicos (número sin distinguir mayúsculas y un casillero por miembro) y un trigger que libera el casillero cuando se elimina un miembro; modelo PDO `Locker` con operaciones de asignar, liberar y eliminar atómicas (`UPDATE/DELETE` condicionados); `LockerController` con validación autoritativa, PRG y acciones mutadoras solo por `POST`; registro `'locker'` en `public/index.php`. En el **CLIENTE**: enlace "Casilleros" en el menú, vistas sanitizadas en `views/lockers/` (listado con filtros GET, alta, edición, asignación) y estilos acotados.

## Technical Context

**Language/Version**: PHP >= 7.4 (CI: 8.1), HTML5, CSS3, JavaScript vanilla

**Primary Dependencies**: `PDO` + `pdo_pgsql` (sin frameworks)

**Storage**: PostgreSQL 12+ (CI: 14) vía `Database::getInstance()->getConnection()`

**Testing**: `php -l`, `phpcs` (PSR-12), `phpstan` nivel 5, reglas estáticas de `.github/workflows/ci-cd.yml`, doble ejecución idempotente de `database/schema.sql` y escenarios E2E de [quickstart.md](quickstart.md)

**Target Platform**: Igual que los módulos existentes (nodo único y despliegue de dos nodos)

**Project Type**: Aplicación web Cliente-Servidor con MVC

**Performance Goals**: Listado y filtros con una sola consulta (JOIN) sin N+1

**Constraints**: Cero `->query()` en código nuevo; todo `echo` de variable en vistas con `htmlspecialchars` en la misma línea; `schema.sql` idempotente (incluido el trigger); helpers del controlador `private`

**Scale/Scope**: 1 tabla, 1 modelo, 1 controlador con 8 acciones públicas, 4 vistas, 1 trigger, entradas en router y menú

## Constitution Check

| Principio | Pre-Diseño | Post-Diseño | Evidencia |
|-----------|-----------|-------------|-----------|
| **I. Separación Cliente-Servidor** | PASS | PASS | Vistas solo presentan y capturan formularios; `LockerController`, `Locker`, `index.php` y `schema.sql` concentran lógica y persistencia. Comentarios `CLIENTE`/`SERVIDOR` en cada archivo nuevo. |
| **II. MVC puro y enrutamiento centralizado** | PASS | PASS | Entrada única `index.php?controller=locker&action=...`; el modelo usa solo el Singleton `Database`; PRG tras cada mutación; helpers `private`. |
| **III. Seguridad por defecto** | PASS | PASS | Prepared statements; `htmlspecialchars` en vistas; validación en servidor; mutaciones solo `POST` (ver [research.md](research.md) §8); sin secretos. |
| **IV. Integridad e idempotencia de BD** | PASS | PASS | `CREATE TABLE IF NOT EXISTS`, `CHECK`, índices únicos `IF NOT EXISTS`, `CREATE OR REPLACE FUNCTION`, `DROP TRIGGER IF EXISTS`, semilla con `WHERE NOT EXISTS`. |
| **V. Calidad y UI consistente** | PASS | PASS | PSR-12, PHPStan 5, reutiliza `header.php`/`footer.php`/`style.css`. |

## Project Structure

### Documentation

```text
specs/003-gestion-casilleros/
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   └── http-routes.md
├── checklists/
│   └── requirements.md
└── tasks.md
```

### Source Code (raíz del repositorio)

```text
database/
└── schema.sql                   # Modificar: tabla lockers, índices, trigger y semilla

models/
└── Locker.php                   # Crear: acceso PDO, catálogos, asignar/liberar/eliminar atómicos

controllers/
└── LockerController.php         # Crear: acciones, validación, filtros, PRG

public/
├── index.php                    # Modificar: registrar 'locker' => 'LockerController'
└── assets/css/style.css         # Modificar: .inline-form

views/
├── layouts/header.php           # Modificar: enlace "Casilleros" y mensajes nuevos
└── lockers/
    ├── index.php                # Crear: listado, filtros y acciones
    ├── create.php               # Crear: alta
    ├── edit.php                 # Crear: edición
    └── assign.php               # Crear: asignación a miembro
```

**Structure Decision**: Se usa la estructura MVC existente sin directorios nuevos. No se modifican `Member.php` ni `MemberController.php`; la liberación al eliminar un miembro la garantiza el trigger.

## Complexity Tracking

| Desviación | Por qué | Alternativa más simple descartada |
|-----------|---------|-----------------------------------|
| Trigger en `members` | `ON DELETE SET NULL` violaría el `CHECK` de coherencia | Quitar el `CHECK` (pierde SC-004) o tocar `MemberController` (acopla módulos) |
| `release`/`delete` por `POST` en vez de `GET` | Evitar CSRF trivial por enlace | Seguir el patrón GET de los otros módulos |
