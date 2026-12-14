# Implementation Plan: Gestión de Alimentación (Dieta Semanal)

**Branch**: `004-gestion-alimentacion` | **Date**: 2026-12-14 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `/specs/004-gestion-alimentacion/spec.md`

## Summary

Implementar el módulo **"Gestión de Alimentación (Dieta Semanal)"** manteniendo la arquitectura **Cliente-Servidor** y el patrón **MVC** puro. En el **SERVIDOR**: tablas `diet_plans` y `diet_meals` en PostgreSQL (`ON DELETE SET NULL` hacia `members`, `ON DELETE CASCADE` hacia las comidas y restricción `UNIQUE (plan_id, day_of_week, meal_type)`), modelos PDO `DietPlan` y `DietMeal`, `DietController` con validación autoritativa, construcción del cuadro semanal y totales calóricos, PRG y mutaciones solo por `POST`, y el registro `'diet'` en `public/index.php`. En el **CLIENTE**: enlace "Alimentación" en el menú, vistas sanitizadas en `views/diet/` (listado con filtros GET, alta, edición, detalle con cuadro semanal y formularios de comida) y estilos acotados.

## Technical Context

**Language/Version**: PHP >= 7.4 (CI: 8.1), HTML5, CSS3, JavaScript vanilla

**Primary Dependencies**: `PDO` + `pdo_pgsql` (sin frameworks)

**Storage**: PostgreSQL 12+ (CI: 14) vía `Database::getInstance()->getConnection()`

**Testing**: `php -l`, `phpcs` (PSR-12), `phpstan` nivel 5, reglas estáticas de `.github/workflows/ci-cd.yml`, doble ejecución idempotente de `database/schema.sql` y escenarios E2E de [quickstart.md](quickstart.md)

**Target Platform**: Igual que los módulos existentes (nodo único y dos nodos)

**Project Type**: Aplicación web Cliente-Servidor con MVC

**Performance Goals**: Detalle del plan con una consulta para el plan y otra para sus comidas (sin N+1); listado con un solo `JOIN` agregado

**Constraints**: Cero `->query()` en código nuevo; todo `echo` de variable en vistas con `htmlspecialchars` en la misma línea; `schema.sql` idempotente (incluida la semilla con `ON CONFLICT`); helpers del controlador `private`

**Scale/Scope**: 2 tablas, 2 modelos, 1 controlador con 12 acciones públicas, 6 vistas, entradas en router y menú

## Constitution Check

| Principio | Pre-Diseño | Post-Diseño | Evidencia |
|-----------|-----------|-------------|-----------|
| **I. Separación Cliente-Servidor** | PASS | PASS | Vistas solo presentan; `DietController`, `DietPlan`, `DietMeal`, `index.php` y `schema.sql` concentran lógica y persistencia. El cuadro semanal y los totales se calculan en el servidor. Comentarios `CLIENTE`/`SERVIDOR` en cada archivo nuevo. |
| **II. MVC puro y enrutamiento centralizado** | PASS | PASS | Entrada única `index.php?controller=diet&action=...`; modelos solo con el Singleton `Database`; PRG tras cada mutación; helpers `private`. |
| **III. Seguridad por defecto** | PASS | PASS | Prepared statements; `htmlspecialchars` en vistas; validación en servidor; mutaciones solo `POST`; sin secretos. |
| **IV. Integridad e idempotencia de BD** | PASS | PASS | `CREATE TABLE IF NOT EXISTS`, `CHECK` de catálogos y rangos, `UNIQUE` del momento de comida, FKs con acción referencial, semilla con `WHERE NOT EXISTS` y `ON CONFLICT DO NOTHING`. |
| **V. Calidad y UI consistente** | PASS | PASS | PSR-12, PHPStan 5, reutiliza `header.php`/`footer.php`/`style.css` y `.inline-form`. |

## Project Structure

### Documentation

```text
specs/004-gestion-alimentacion/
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
└── schema.sql                   # Modificar: diet_plans, diet_meals, índices y semilla

models/
├── DietPlan.php                 # Crear: acceso PDO a planes, catálogos, filtros, contador de comidas
└── DietMeal.php                 # Crear: acceso PDO a comidas, unicidad por momento

controllers/
└── DietController.php           # Crear: acciones de planes y comidas, validación, cuadro semanal

models/
└── Role.php                     # Modificar: registrar 'diet' => 'Alimentación' en AVAILABLE_MODULES (menú y permisos por rol)

public/
├── index.php                    # Modificar: registrar 'diet' => 'DietController'
└── assets/css/style.css         # Modificar: .table-scroll, .diet-grid, .meal-cell, .kcal-over

views/
└── diet/
    ├── index.php                # Crear: listado, filtros y acciones
    ├── create.php               # Crear: alta de plan
    ├── edit.php                 # Crear: edición de plan
    ├── show.php                 # Crear: detalle con cuadro semanal
    ├── meal_create.php          # Crear: alta de comida
    └── meal_edit.php            # Crear: edición de comida
```

**Structure Decision**: Se usa la estructura MVC existente sin directorios nuevos. No se modifican `Member.php`, `MemberController.php` ni otros módulos: la conservación de planes al borrar un miembro la resuelve `ON DELETE SET NULL`.

## Complexity Tracking

| Desviación | Por qué | Alternativa más simple descartada |
|-----------|---------|-----------------------------------|
| `delete`/`deleteMeal` por `POST` en vez de `GET` | Evitar CSRF trivial por enlace (mismo criterio que casilleros) | Seguir el patrón GET de rutinas/servicios |
| Cuadro semanal construido en el controlador | Mantener la vista sin lógica de negocio | Calcular totales en la vista |

No hay violaciones constitucionales.
