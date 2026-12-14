# Módulo 4 — Gestión de Alimentación y Dietas Semanales

> **Estado**: Especificación preliminar (Fase 2). No implementado en código ni en base de datos. Respeta la [Arquitectura Objetivo](../arquitectura/arquitectura-objetivo.md) (PHP + MVC + SSR + PostgreSQL).

---

## 1. Objetivo

Permitir registrar, organizar y consultar **planes de alimentación y dietas semanales** asignados a los miembros del gimnasio, estructurados de **Lunes a Domingo** y divididos en cinco tiempos de comida (desayuno, media mañana, almuerzo, merienda y cena), incluyendo descripción y calorías estimadas.

> **Límite explícito de alcance**: Este módulo es estrictamente administrativo y organizativo. **No debe emitir recomendaciones médicas, prescripciones clínicas ni diagnósticos nutricionales automatizados.**

---

## 2. Alcance funcional

- Crear y editar planes alimenticios asignados a un miembro (nombre, objetivo general, meta calórica diaria opcional, vigencia, notas y opcionalmente instructor responsable).
- Organizar las comidas de **Lunes a Domingo** para los 5 tiempos de comida:
  1. Desayuno (`breakfast`)
  2. Media mañana (`mid_morning`)
  3. Almuerzo (`lunch`)
  4. Merienda (`afternoon_snack`)
  5. Cena (`dinner`)
- Registrar descripción y calorías aproximadas por comida.
- Consultar la dieta semanal en una matriz/tabla organizada por **día de la semana y tipo de comida**, mostrando el total estimado de calorías por día.
- Editar y finalizar planes alimenticios conservando el historial.

---

## 3. Usuarios y permisos (Roles)

| Rol | Planes alimenticios (`diet_plans`) | Comidas semanales (`diet_meals`) |
| :--- | :--- | :--- |
| `admin` | CRUD completo, activar/finalizar | CRUD completo |
| `instructor` | CRUD completo, activar/finalizar | CRUD completo |
| `employee` | Lectura | Lectura |

---

## 4. Operaciones CRUD y acciones HTTP

| Acción (`?controller=diet&action=...`) | Método HTTP | Descripción |
| :--- | :--- | :--- |
| `index` | `GET` | Lista planes alimenticios filtrables por miembro y estado |
| `show` | `GET` | Vista semanal organizada por día (Lunes–Domingo) y tipo de comida con totales diarios |
| `create` | `GET` | Formulario para crear plan alimenticio |
| `store` | `POST` | Crea plan en `diet_plans` |
| `edit` | `GET` | Formulario para editar cabecera del plan (`id`) |
| `update` | `POST` | Actualiza cabecera del plan |
| `toggleStatus` | `POST` | Cambia estado entre `active` y `finished` |
| `saveMeal` | `POST` | Crea o actualiza una comida (`diet_plan_id`, `day_of_week`, `meal_type`) |
| `deleteMeal` | `POST` | Elimina una comida específica (`POST` + CSRF) |

---

## 5. Reglas de negocio

1. **Unicidad por celda semanal**: en un mismo `diet_plan_id`, no pueden existir dos registros para la misma combinación `(day_of_week, meal_type)`. Se controla mediante `UNIQUE (diet_plan_id, day_of_week, meal_type)` y operación upsert controlada o edición explícita.
2. **Asignación a miembro válido**: todo plan pertenece a un miembro de `members` (al crear un plan nuevo, el miembro debe estar en estado `'active'`).
3. **Sin diagnóstico clínico**: la interfaz deberá incluir una nota informativa aclarando que el plan es un registro orientativo de organización alimentaria y no constituye diagnóstico médico ni prescripción clínica.
4. **Cálculo informativo de calorías**: la vista semanal puede sumar las `calories` ingresadas por día únicamente como suma aritmética informativa de los datos registrados.
5. **Coherencia de vigencia**: si se ingresa `end_date`, debe ser `>= start_date`.
6. **Historial preservado**: al finalizar un plan (`status = 'finished'`), permanece consultable.

---

## 6. Validaciones (Servidor obligatorio)

- **Cabecera (`diet_plans`)**:
  - `member_id`: entero positivo existente en `members`.
  - `instructor_id`: opcional; si se proporciona, entero positivo existente en `instructors` *(según ADR-003)*.
  - `name`: requerido, 2–120 caracteres.
  - `goal`: opcional, máximo 100 caracteres.
  - `daily_calories_target`: opcional, entero `> 0` (ej. 800–10000).
  - `start_date`: fecha `YYYY-MM-DD` válida; `end_date`: opcional y `>= start_date`.
  - `status`: lista blanca `['active', 'finished']`.
- **Comidas (`diet_meals`)**:
  - `diet_plan_id`: entero positivo existente en `diet_plans`.
  - `day_of_week`: entero entre `1` (Lunes) y `7` (Domingo).
  - `meal_type`: lista blanca estricta `['breakfast', 'mid_morning', 'lunch', 'afternoon_snack', 'dinner']`.
  - `description`: requerido, texto no vacío.
  - `calories`: opcional, entero `>= 0` (ej. 0–5000).
- Verificación obligatoria de método `POST` y token CSRF en todas las mutaciones.

---

## 7. Relaciones con módulos existentes

- **`members`**: relación `1:N` hacia `diet_plans(member_id)` (`ON DELETE RESTRICT`).
- **`instructors`** *(condicional a ADR-003)*: relación `1:N` opcional hacia `diet_plans(instructor_id)` (`ON DELETE SET NULL`).

---

## 8. Diseño de datos

### Tablas propuestas

#### `diet_plans`
- **PK**: `id SERIAL PRIMARY KEY`
- **FKs**:
  - `member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE RESTRICT`
  - `instructor_id INTEGER NULL REFERENCES instructors(id) ON DELETE SET NULL` *(según ADR-003)*
- **Campos**: `name VARCHAR(120) NOT NULL`, `goal VARCHAR(100)`, `daily_calories_target INTEGER`, `start_date DATE NOT NULL DEFAULT CURRENT_DATE`, `end_date DATE`, `status VARCHAR(20) NOT NULL DEFAULT 'active'`, `notes TEXT`, `created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`, `updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`.
- **Restricciones**: `CHECK (daily_calories_target IS NULL OR daily_calories_target > 0)`, `CHECK (end_date IS NULL OR end_date >= start_date)`, `CHECK (status IN ('active', 'finished'))`.
- **Índices**: `idx_diet_plans_member_status (member_id, status)`.

#### `diet_meals`
- **PK**: `id SERIAL PRIMARY KEY`
- **FK**: `diet_plan_id INTEGER NOT NULL REFERENCES diet_plans(id) ON DELETE CASCADE`
- **Campos**: `day_of_week SMALLINT NOT NULL`, `meal_type VARCHAR(20) NOT NULL`, `description TEXT NOT NULL`, `calories INTEGER`, `notes TEXT`.
- **Restricciones**:
  - `UNIQUE (diet_plan_id, day_of_week, meal_type)`
  - `CHECK (day_of_week BETWEEN 1 AND 7)`
  - `CHECK (meal_type IN ('breakfast', 'mid_morning', 'lunch', 'afternoon_snack', 'dinner'))`
  - `CHECK (calories IS NULL OR calories >= 0)`
- **Índices**: `UNIQUE` compuesto + `idx_diet_meals_plan_day (diet_plan_id, day_of_week)`.

---

## 9. Estructura MVC

- **Controlador**: `controllers/DietController.php` (`class DietController`).
- **Modelos**:
  - `models/DietPlan.php` (`class DietPlan`): CRUD de planes, consulta filtrada por miembro y cambio de estado.
  - `models/DietMeal.php` (`class DietMeal`): consulta estructurada por día/tipo, guardado (insert/update) y eliminación de comida.
- **Vistas**:
  - `views/diets/index.php` (listado de planes alimenticios).
  - `views/diets/create.php` (crear plan).
  - `views/diets/edit.php` (editar cabecera del plan).
  - `views/diets/show.php` (tabla semanal organizada por Lunes–Domingo × 5 tiempos de comida, totales diarios de calorías y formulario para registrar/actualizar comidas).

---

## 10. Casos de uso principales

1. **CU-DIE-01**: El instructor crea un plan semanal "Plan Semanal Balanceado" para un miembro activo.
2. **CU-DIE-02**: El instructor registra desayuno, media mañana, almuerzo, merienda y cena para Lunes y Martes con descripción y calorías.
3. **CU-DIE-03**: El empleado consulta la dieta semanal del miembro en `show` y visualiza la grilla organizada por día y tipo de comida con suma diaria de calorías.
4. **CU-DIE-04**: El instructor actualiza la cena del Lunes y posteriormente finaliza el plan al terminar la semana/mes.

---

## 11. Casos de prueba

| ID | Escenario | Resultado esperado |
| :--- | :--- | :--- |
| **CP-DIE-01** | Crear plan alimenticio válido con rol `instructor` | Inserta en `diet_plans` con `status = 'active'`. |
| **CP-DIE-02** | Registrar comida con `meal_type` inválido (ej. `'brunch'`) o `day_of_week = 0` | Rechazado por validación de servidor sin modificar BD. |
| **CP-DIE-03** | Guardar comida con `calories = -100` | Rechazado por validación y `CHECK (calories >= 0)`. |
| **CP-DIE-04** | Guardar nuevamente el desayuno del Lunes en el mismo plan | Actualiza la celda existente sin violar `UNIQUE (diet_plan_id, day_of_week, meal_type)`. |
| **CP-DIE-05** | Consultar `show` de un plan semanal | Presenta matriz ordenada Lunes–Domingo con los 5 tiempos de comida y total de calorías diario correcto. |
| **CP-DIE-06** | Intentar modificar dieta con rol `employee` | Servidor responde `HTTP 403 Forbidden`. |
| **CP-DIE-07** | Finalizar plan alimenticio (`POST` + CSRF) | Cambia `status` a `finished` manteniendo visible el historial. |
