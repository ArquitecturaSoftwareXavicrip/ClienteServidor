# Modelo de Datos: Gestión de Rutinas de Ejercicios

**Feature**: `001-exercise-routines` | **Fecha**: 2026-12-12 | **Base**: [spec.md](spec.md), [research.md](research.md)

---

## 1. Diagrama Entidad-Relación (PostgreSQL)

```text
+--------------------+          +--------------------------------+          +-----------------------------+
|      members       |          |            routines            |          |      routine_exercises      |
+--------------------+          +--------------------------------+          +-----------------------------+
| PK id              |<--0..N---| PK id                          |<--1..N---| PK id                       |
|    name            |  ON DEL  | FK member_id (NULL allowed)    |  ON DEL  | FK routine_id (NOT NULL)    |
|    email (UNIQUE)  |  SET NULL|    name (VARCHAR 100)          |  CASCADE |    name (VARCHAR 100)       |
|    phone           |          |    goal (VARCHAR 50)           |          |    muscle_group (VARCHAR 50)|
|    registration_dt |          |    difficulty (VARCHAR 20)     |          |    sets (INTEGER 1..50)     |
|    status          |          |    duration_minutes (1..300)   |          |    reps (VARCHAR 50)        |
|    created_at      |          |    frequency (VARCHAR 100)     |          |    rest_seconds (0..600)    |
+--------------------+          |    description (TEXT)          |          |    exercise_order (>= 1)    |
                                |    status ('active'|'inactive')|          |    notes (TEXT)             |
                                |    created_at (TIMESTAMP)      |          |    created_at (TIMESTAMP)   |
                                +--------------------------------+          +-----------------------------+
```

---

## 2. Definición de Entidades y Tablas

### 2.1. `routines` (Nueva tabla en `database/schema.sql`)

Representa una rutina de entrenamiento general (`member_id IS NULL`) o personalizada para un miembro registrado (`member_id IS NOT NULL`).

| Columna | Tipo PostgreSQL | Restricciones | Default | Descripción |
|---------|-----------------|---------------|---------|-------------|
| `id` | `SERIAL` | `PRIMARY KEY` | Autoincremental | Identificador único de la rutina |
| `member_id` | `INTEGER` | `NULL`, `REFERENCES members(id) ON DELETE SET NULL` | `NULL` | Miembro asignado; `NULL` indica rutina `"General"` |
| `name` | `VARCHAR(100)` | `NOT NULL` | — | Nombre descriptivo de la rutina |
| `goal` | `VARCHAR(50)` | `NOT NULL`, `CHECK (goal IN ('Fuerza', 'Hipertrofia', 'Pérdida de peso', 'Resistencia', 'Flexibilidad', 'General'))` | — | Objetivo principal del plan |
| `difficulty` | `VARCHAR(20)` | `NOT NULL`, `CHECK (difficulty IN ('Principiante', 'Intermedio', 'Avanzado'))` | — | Nivel de dificultad |
| `duration_minutes` | `INTEGER` | `NOT NULL`, `CHECK (duration_minutes BETWEEN 1 AND 300)` | — | Duración estimada por sesión (minutos) |
| `frequency` | `VARCHAR(100)` | `NOT NULL` | — | Frecuencia semanal o días sugeridos |
| `description` | `TEXT` | `NULL` | `NULL` | Notas generales u observaciones |
| `status` | `VARCHAR(20)` | `NOT NULL`, `CHECK (status IN ('active', 'inactive'))` | `'active'` | Estado operativo (`active` = Activa, `inactive` = Inactiva) |
| `created_at` | `TIMESTAMP` | `NOT NULL` | `CURRENT_TIMESTAMP` | Fecha y hora de registro |

**Índices recomendados**:
- `idx_routines_member_id` sobre `routines(member_id)` para acelerar el filtro por miembro.
- `idx_routines_difficulty_status` sobre `routines(difficulty, status)` para acelerar filtros combinados.

**Nota de consulta PostgreSQL (`exercise_count`)**:
- Al consultar rutinas con conteo de ejercicios en PostgreSQL, `models/Routine.php` MUST cumplir con `GROUP BY` estricto (ya sea uniendo una subconsulta agregada `(SELECT routine_id, COUNT(*) AS exercise_count FROM routine_exercises GROUP BY routine_id)` o agrupando explícitamente por todas las columnas no agregadas `r.id, ..., m.name`) para evitar errores `SQLSTATE[42803]`.

---

### 2.2. `routine_exercises` (Nueva tabla en `database/schema.sql`)

Representa un ejercicio específico dentro de una rutina (`1:N`). Su ciclo de vida depende directamente de la rutina padre.

| Columna | Tipo PostgreSQL | Restricciones | Default | Descripción |
|---------|-----------------|---------------|---------|-------------|
| `id` | `SERIAL` | `PRIMARY KEY` | Autoincremental | Identificador único del ejercicio |
| `routine_id` | `INTEGER` | `NOT NULL`, `REFERENCES routines(id) ON DELETE CASCADE` | — | Rutina a la que pertenece el ejercicio |
| `name` | `VARCHAR(100)` | `NOT NULL` | — | Nombre del ejercicio |
| `muscle_group` | `VARCHAR(50)` | `NOT NULL`, `CHECK (muscle_group IN ('Pecho', 'Espalda', 'Piernas', 'Hombros', 'Brazos', 'Core', 'Cardio', 'Cuerpo completo'))` | — | Grupo muscular trabajado |
| `sets` | `INTEGER` | `NOT NULL`, `CHECK (sets BETWEEN 1 AND 50)` | — | Cantidad de series |
| `reps` | `VARCHAR(50)` | `NOT NULL` | — | Repeticiones o duración por serie (ej. `"10-12"`, `"45 seg"`) |
| `rest_seconds` | `INTEGER` | `NULL`, `CHECK (rest_seconds IS NULL OR (rest_seconds >= 0 AND rest_seconds <= 600))` | `NULL` | Descanso entre series en segundos (opcional) |
| `exercise_order` | `INTEGER` | `NOT NULL`, `CHECK (exercise_order >= 1)` | `1` | Orden de ejecución dentro de la rutina |
| `notes` | `TEXT` | `NULL` | `NULL` | Indicaciones técnicas o variantes |
| `created_at` | `TIMESTAMP` | `NOT NULL` | `CURRENT_TIMESTAMP` | Fecha y hora de registro |

**Índices recomendados**:
- `idx_routine_exercises_routine_id` sobre `routine_exercises(routine_id, exercise_order)` para consultar ejercicios ordenados por rutina.

---

### 2.3. `members` (Tabla existente - sin modificaciones de estructura)

Se mantiene intacta en `database/schema.sql`. La única relación nueva es la referencia entrante desde `routines.member_id` con `ON DELETE SET NULL`.

---

## 3. Reglas de Validación (SERVIDOR)

Todas las entradas se recortan (`trim`) antes de validarse en `controllers/RoutineController.php`. Para mediciones de longitud máxima compatibles con PHP sin requerir `ext-mbstring` en `composer.json`, el controlador MUST usar `mb_strlen($value, 'UTF-8')` cuando `function_exists('mb_strlen')` esté disponible y `strlen($value)` como respaldo.

### 3.1. Validación de Rutina (`RoutineController::validateRoutine`)

| Campo | Regla obligatoria | Rango / Longitud / Catálogo | Mensaje de error (español) |
|-------|-------------------|-----------------------------|----------------------------|
| `name` | Requerido, no solo espacios | `1..100` caracteres (`stringLength`) | `'El nombre de la rutina es requerido'` / `'El nombre no puede superar 100 caracteres'` |
| `goal` | Requerido | Catálogo `Routine::GOALS` | `'Debe seleccionar un objetivo válido'` |
| `difficulty` | Requerido | Catálogo `Routine::DIFFICULTIES` | `'Debe seleccionar un nivel de dificultad válido'` |
| `duration_minutes` | Requerido, entero válido | `1 <= valor <= 300` | `'La duración estimada debe ser un número entero entre 1 y 300 minutos'` |
| `frequency` | Requerido, no solo espacios | `1..100` caracteres (`stringLength`) | `'La frecuencia semanal es requerida'` / `'La frecuencia no puede superar 100 caracteres'` |
| `member_id` | Opcional (`''` -> `null`) | Si se envía, entero > 0 existente en `members` | `'El miembro seleccionado no es válido'` |
| `description` | Opcional (`''` -> `null`) | Texto libre | — |
| `status` | Requerido en edición; default `'active'` en alta | `'active'`, `'inactive'` | `'El estado seleccionado no es válido'` |

### 3.2. Validación de Ejercicio (`RoutineController::validateExercise`)

| Campo | Regla obligatoria | Rango / Longitud / Catálogo | Mensaje de error (español) |
|-------|-------------------|-----------------------------|----------------------------|
| `name` | Requerido, no solo espacios | `1..100` caracteres (`stringLength`) | `'El nombre del ejercicio es requerido'` / `'El nombre del ejercicio no puede superar 100 caracteres'` |
| `muscle_group` | Requerido | Catálogo `RoutineExercise::MUSCLE_GROUPS` | `'Debe seleccionar un grupo muscular válido'` |
| `sets` | Requerido, entero válido | `1 <= valor <= 50` | `'Las series deben ser un número entero entre 1 y 50'` |
| `reps` | Requerido, no solo espacios | `1..50` caracteres (`stringLength`) | `'Las repeticiones o duración son requeridas'` / `'Las repeticiones no pueden superar 50 caracteres'` |
| `rest_seconds` | Opcional (`''` -> `null`) | Si se envía, entero `0 <= valor <= 600` | `'El descanso debe ser un número entero entre 0 y 600 segundos'` |
| `exercise_order` | Requerido, entero válido | `valor >= 1` | `'El orden de ejecución debe ser un número entero mayor o igual a 1'` |
| `notes` | Opcional (`''` -> `null`) | Texto libre | — |

---

## 4. Transiciones de Estado y Ciclo de Vida

1. **Estado de la Rutina (`routines.status`)**:
   - Alta: inicia en `'active'` (Activa) o `'inactive'` si el usuario lo selecciona explícitamente.
   - Edición: transición bidireccional libre `'active'` $\leftrightarrow$ `'inactive'`.
2. **Asignación de Miembro (`routines.member_id`)**:
   - `NULL` (`"General"`) $\leftrightarrow$ `member_id` válido (`members.id`).
   - Al eliminar un miembro (`DELETE FROM members WHERE id = :id`): PostgreSQL ejecuta `ON DELETE SET NULL`, pasando automáticamente sus rutinas a `"General"` (`member_id = NULL`) sin eliminar ninguna rutina (`FR-012`, `SC-004`).
3. **Eliminación de Rutina (`DELETE FROM routines WHERE id = :id`)**:
   - PostgreSQL ejecuta `ON DELETE CASCADE` sobre `routine_exercises.routine_id`, eliminando todos sus ejercicios asociados en la misma operación (`FR-007`, `SC-005`).

---

## 5. Estrategia de Datos Iniciales Idempotentes (`FR-014`)

En `database/schema.sql`, después de las tablas e índices, se sembrarán 3 rutinas representativas y 9 ejercicios (3 por rutina) usando `INSERT INTO ... SELECT ... WHERE NOT EXISTS (...)`:

1. **"Fuerza Base Cuerpo Completo"** (`goal`: `'Fuerza'`, `difficulty`: `'Principiante'`, `duration_minutes`: `45`, `frequency`: `'Lunes, Miércoles, Viernes'`, `member_id`: `NULL` [General], `status`: `'active'`):
   - `1.` Sentadilla con peso corporal (`Piernas`, `3` series, `12-15 reps`, `60` seg)
   - `2.` Flexiones de pecho (`Pecho`, `3` series, `8-12 reps`, `60` seg)
   - `3.` Plancha abdominal (`Core`, `3` series, `30 seg`, `45` seg)
2. **"Hipertrofia Tren Superior"** (`goal`: `'Hipertrofia'`, `difficulty`: `'Intermedio'`, `duration_minutes`: `60`, `frequency`: `'Martes, Jueves'`, `member_id`: buscado por `email = 'juan.perez@email.com'`, `status`: `'active'`):
   - `1.` Press de banca con barra (`Pecho`, `4` series, `8-10 reps`, `90` seg)
   - `2.` Remo con mancuerna (`Espalda`, `4` series, `10-12 reps`, `75` seg)
   - `3.` Press militar con mancuernas (`Hombros`, `3` series, `10 reps`, `75` seg)
3. **"Acondicionamiento Metabólico"** (`goal`: `'Pérdida de peso'`, `difficulty`: `'Avanzado'`, `duration_minutes`: `40`, `frequency`: `'Lunes, Jueves, Sábado'`, `member_id`: `NULL` [General], `status`: `'active'`):
   - `1.` Burpees (`Cuerpo completo`, `4` series, `15 reps`, `45` seg)
   - `2.` Kettlebell Swing (`Piernas`, `4` series, `20 reps`, `45` seg)
   - `3.` Salto de cuerda (`Cardio`, `4` series, `60 seg`, `30` seg)

Para garantizar idempotencia estricta sin exigir `UNIQUE(name)`:
- Cada rutina semilla se inserta únicamente si no existe una rutina previa con ese mismo nombre (`WHERE NOT EXISTS (SELECT 1 FROM routines WHERE name = ...)`).
- Cada ejercicio semilla busca el `id` de su rutina padre por nombre y se inserta únicamente si no existe ya ese ejercicio dentro de esa rutina (`WHERE NOT EXISTS (SELECT 1 FROM routine_exercises WHERE routine_id = r.id AND name = ...)`).
