# Investigación Técnica y Decisiones de Diseño: Gestión de Alimentación (Dieta Semanal)

**Feature**: `004-gestion-alimentacion` | **Fecha**: 2026-12-14 | **Especificación**: [spec.md](spec.md)

Decisiones técnicas para implementar el módulo preservando la arquitectura **Cliente-Servidor** y el patrón **MVC** puro (mismo enfoque que `001-exercise-routines` y `003-gestion-casilleros`).

---

## 1. Un controlador (`DietController`) y dos modelos (`DietPlan`, `DietMeal`)

- **Decision**: Registrar `'diet' => 'DietController'` en `public/index.php`. Planes y comidas se gestionan desde `controllers/DietController.php`; el acceso a datos se separa en `models/DietPlan.php` y `models/DietMeal.php`. Se reutiliza `models/Member.php` para listar y validar miembros.
- **Rationale**: Una sola entrada de módulo en el router y el menú, y una entidad por modelo, igual que rutinas/ejercicios.
- **Alternatives considered**: Dos controladores (plan y comida): descartado, fragmenta un módulo cohesivo; un modelo único: descartado, mezcla consultas de dos entidades.

## 2. Nombres de tablas y claves

- **Decision**: `diet_plans` y `diet_meals`. En la ruta y el menú el módulo se llama `diet` / "Alimentación".
- **Rationale**: Evita ambigüedad con `membership_types` y deja claro que son planes de dieta.

## 3. Integridad referencial en PostgreSQL

- **Decision**:
  - `diet_plans.member_id REFERENCES members(id) ON DELETE SET NULL` (FR-013 / SC-006).
  - `diet_meals.plan_id REFERENCES diet_plans(id) ON DELETE CASCADE` (FR-007).
- **Rationale**: Aquí, a diferencia de casilleros, `SET NULL` es suficiente: un plan sin miembro es un plan válido ("General"), por lo que no se necesita trigger.

## 4. Una comida por plan, día y tipo: restricción única

- **Decision**: `UNIQUE (plan_id, day_of_week, meal_type)` en `diet_meals`. El modelo captura `SQLSTATE 23505` en alta y edición y lo traduce a un error de campo; el controlador además verifica antes con `mealSlotExists()` para dar el mensaje sin depender de la excepción.
- **Rationale**: Solo la restricción es segura ante concurrencia (FR-010 / SC-003); la verificación previa mejora la experiencia en el caso normal.
- **Alternatives considered**: Permitir varias entradas por momento: descartado, rompe el cuadro semanal simple y el conteo por tipo.

## 5. Catálogos como `CHECK` y constantes del modelo

- **Decision**: Objetivo, estado, día y tipo de comida con `CHECK (... IN (...))` en `schema.sql` y constantes espejo en los modelos (`DietPlan::GOALS`, `DietPlan::STATUSES`, `DietMeal::DAYS`, `DietMeal::MEAL_TYPES`). El orden de las constantes define el orden de visualización (Lunes→Domingo, Desayuno→Cena).
- **Rationale**: Igual que `Routine::GOALS`; el motor rechaza valores inválidos aunque falle el controlador.

## 6. Ordenamiento y cuadro semanal calculados en el servidor sin N+1

- **Decision**: `DietMeal::getByPlanId()` devuelve todas las comidas del plan en una sola consulta. `DietController::buildWeeklyGrid()` (privado) las agrupa en un arreglo `[día][tipo] => comida` y calcula `day_totals[día]` (suma de `calories`, tomando `NULL` como 0) iterando en el orden de las constantes. La vista solo recorre el resultado.
- **Rationale**: Una consulta por detalle; el orden semántico (no alfabético) se resuelve en PHP en vez de con `CASE` en SQL; la vista no contiene lógica de negocio (SC-004).
- **Alternatives considered**: `ORDER BY CASE day_of_week ...` y `SUM` en SQL: válido, pero duplicaría el orden de los catálogos en SQL y PHP.

## 7. Total diario vs meta: informativo, no bloqueante

- **Decision**: La vista muestra `total / meta kcal` por día; si el total supera la meta se marca con un estilo (`.kcal-over`) sin impedir el guardado.
- **Rationale**: La spec lo define como dato informativo (Edge Cases).

## 8. Contador de comidas en el listado

- **Decision**: `LEFT JOIN` con subconsulta agregada `(SELECT plan_id, COUNT(*) AS meal_count FROM diet_meals GROUP BY plan_id)`, igual que `exercise_count` en rutinas, para cumplir el `GROUP BY` estricto de PostgreSQL.

## 9. Operaciones destructivas vía POST

- **Decision**: `delete` y `deleteMeal` solo aceptan `POST` (formulario en línea con `confirm()`), reutilizando el estilo `.inline-form` ya existente (módulo de casilleros).
- **Rationale**: Mismo criterio que casilleros: un enlace `GET` que borra datos puede dispararse desde otra página (CSRF trivial). No se modifican los módulos antiguos.

## 10. Edición de una comida: mover a otro día o tipo

- **Decision**: Se permite cambiar día y tipo de una comida existente; la unicidad se evalúa excluyendo su propio `id`. El `plan_id` nunca viene del formulario en edición: se toma de la BD (como en rutinas).

## 11. Alta rápida desde el cuadro

- **Decision**: Cada celda vacía del cuadro enlaza a `createMeal&plan_id=X&day=Y&meal_type=Z`; el servidor valida `day` y `meal_type` contra los catálogos antes de pre-seleccionarlos (valores inválidos se ignoran).

## 12. Semilla idempotente

- **Decision**: 3 planes sembrados con `INSERT ... SELECT ... WHERE NOT EXISTS (name)` (sin `UNIQUE(name)`, como en rutinas); sus comidas con `INSERT ... SELECT ... FROM (VALUES ...) ... ON CONFLICT (plan_id, day_of_week, meal_type) DO NOTHING`. El miembro del plan personalizado se resuelve por `email = 'juan.perez@email.com'`; si no existe, el plan queda "General".
