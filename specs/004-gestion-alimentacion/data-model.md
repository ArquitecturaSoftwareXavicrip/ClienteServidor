# Modelo de Datos: Gestión de Alimentación (Dieta Semanal)

**Feature**: `004-gestion-alimentacion` | **Fecha**: 2026-12-14 | **Base**: [spec.md](spec.md), [research.md](research.md)

---

## 1. Diagrama Entidad-Relación (PostgreSQL)

```text
+------------------+          +-------------------------------+          +--------------------------------+
|     members      |          |          diet_plans           |          |          diet_meals            |
+------------------+          +-------------------------------+          +--------------------------------+
| PK id            |<--0..N---| PK id                         |<--0..N---| PK id                          |
|    name          |  ON DEL  | FK member_id (NULL allowed)   |  ON DEL  | FK plan_id (NOT NULL)          |
|    email         |  SET NULL|    name (VARCHAR 100)         |  CASCADE |    day_of_week (VARCHAR 10)    |
|    status        |          |    goal (VARCHAR 30)          |          |    meal_type (VARCHAR 20)      |
|    ...           |          |    daily_calories (500..10000)|          |    description (VARCHAR 500)   |
+------------------+          |    description (TEXT)         |          |    calories (0..5000, NULL)    |
                              |    status (active|inactive)   |          |    notes (TEXT)                |
                              |    created_at                 |          |    created_at                  |
                              +-------------------------------+          |  UNIQUE(plan_id,day,meal_type) |
                                                                         +--------------------------------+
```

---

## 2. Tabla `diet_plans` (nueva en `database/schema.sql`)

| Columna | Tipo PostgreSQL | Restricciones | Default | Descripción |
|---------|-----------------|---------------|---------|-------------|
| `id` | `SERIAL` | `PRIMARY KEY` | Autoincremental | Identificador |
| `member_id` | `INTEGER` | `NULL`, `REFERENCES members(id) ON DELETE SET NULL` | `NULL` | Miembro asignado; `NULL` = "General" |
| `name` | `VARCHAR(100)` | `NOT NULL` | — | Nombre del plan |
| `goal` | `VARCHAR(30)` | `NOT NULL`, `CHECK (goal IN ('Pérdida de peso','Ganancia muscular','Mantenimiento','Definición','Salud general'))` | — | Objetivo |
| `daily_calories` | `INTEGER` | `NOT NULL`, `CHECK (daily_calories BETWEEN 500 AND 10000)` | — | Meta diaria de calorías |
| `description` | `TEXT` | `NULL` | `NULL` | Indicaciones generales |
| `status` | `VARCHAR(20)` | `NOT NULL`, `CHECK (status IN ('active','inactive'))` | `'active'` | Estado |
| `created_at` | `TIMESTAMP` | `NOT NULL` | `CURRENT_TIMESTAMP` | Fecha de registro |

**Índices**: `idx_diet_plans_member_id (member_id)`, `idx_diet_plans_goal_status (goal, status)`.

## 3. Tabla `diet_meals` (nueva en `database/schema.sql`)

| Columna | Tipo PostgreSQL | Restricciones | Default | Descripción |
|---------|-----------------|---------------|---------|-------------|
| `id` | `SERIAL` | `PRIMARY KEY` | Autoincremental | Identificador |
| `plan_id` | `INTEGER` | `NOT NULL`, `REFERENCES diet_plans(id) ON DELETE CASCADE` | — | Plan padre |
| `day_of_week` | `VARCHAR(10)` | `NOT NULL`, `CHECK (day_of_week IN ('Lunes','Martes','Miércoles','Jueves','Viernes','Sábado','Domingo'))` | — | Día |
| `meal_type` | `VARCHAR(20)` | `NOT NULL`, `CHECK (meal_type IN ('Desayuno','Media mañana','Almuerzo','Merienda','Cena'))` | — | Momento del día |
| `description` | `VARCHAR(500)` | `NOT NULL` | — | Alimentos de la comida |
| `calories` | `INTEGER` | `NULL`, `CHECK (calories IS NULL OR calories BETWEEN 0 AND 5000)` | `NULL` | Calorías estimadas |
| `notes` | `TEXT` | `NULL` | `NULL` | Observaciones |
| `created_at` | `TIMESTAMP` | `NOT NULL` | `CURRENT_TIMESTAMP` | Fecha de registro |

**Restricción única**: `CONSTRAINT uq_diet_meals_slot UNIQUE (plan_id, day_of_week, meal_type)`. Su índice implícito también acelera la consulta por `plan_id`.

> `CREATE TABLE IF NOT EXISTS` con la restricción dentro de la definición mantiene `schema.sql` idempotente.

---

## 4. Reglas de validación (servidor)

### Plan (`validatePlan`)

| Campo | Regla | Mensaje |
|-------|-------|---------|
| `name` | `trim`, obligatorio, ≤ 100 | `El nombre del plan es requerido` / `El nombre no puede superar 100 caracteres` |
| `goal` | En `DietPlan::GOALS` | `Debe seleccionar un objetivo válido` |
| `daily_calories` | Entero 500–10000 | `Las calorías diarias deben ser un número entero entre 500 y 10000` |
| `member_id` | Vacío (General) o miembro existente | `El miembro seleccionado no es válido` |
| `status` | `active` o `inactive` | `El estado seleccionado no es válido` |

### Comida (`validateMeal`)

| Campo | Regla | Mensaje |
|-------|-------|---------|
| `day_of_week` | En `DietMeal::DAYS` | `Seleccione un día válido` |
| `meal_type` | En `DietMeal::MEAL_TYPES` | `Seleccione un tipo de comida válido` |
| (día + tipo) | No existe otra comida igual en el plan (excluyendo la propia al editar) | `Ese momento ya tiene una comida registrada. Edite la existente.` |
| `description` | `trim`, obligatorio, ≤ 500 | `Describa los alimentos de la comida` / `No puede superar 500 caracteres` |
| `calories` | Vacío o entero 0–5000 | `Las calorías deben ser un número entero entre 0 y 5000` |

## 5. Estructura del cuadro semanal (construida en el SERVIDOR)

```text
$grid = [
  'Lunes'   => ['Desayuno' => [meal|null], 'Media mañana' => [...], ..., 'Cena' => [...]],
  ...
  'Domingo' => [...],
];
$dayTotals = ['Lunes' => 1850, 'Martes' => 0, ...];   // suma de calories (NULL = 0)
```

## 6. Datos semilla (idempotentes)

| Plan | Objetivo | Meta | Miembro | Comidas sembradas |
|------|----------|------|---------|-------------------|
| `Pérdida de Peso Base` | Pérdida de peso | 1800 | General | Lunes: Desayuno, Almuerzo, Cena · Martes: Desayuno, Almuerzo |
| `Volumen Limpio` | Ganancia muscular | 3000 | Juan Pérez (`juan.perez@email.com`) | Lunes: Desayuno, Media mañana, Almuerzo, Cena |
| `Mantenimiento Equilibrado` | Mantenimiento | 2200 | General | Lunes: Desayuno, Almuerzo · Miércoles: Cena |

Planes: `INSERT ... SELECT ... WHERE NOT EXISTS (SELECT 1 FROM diet_plans WHERE name = ...)`. Comidas: `INSERT ... SELECT p.id, v.* FROM (VALUES ...) v JOIN diet_plans p ON p.name = v.plan_name ... ON CONFLICT ON CONSTRAINT uq_diet_meals_slot DO NOTHING`.
