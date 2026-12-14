# Módulo 3 — Gestión de Rutinas de Ejercicios

> **Estado**: Especificación preliminar (Fase 2). No implementado en código ni en base de datos. Respeta la [Arquitectura Objetivo](../arquitectura/arquitectura-objetivo.md) (PHP + MVC + SSR + PostgreSQL).

---

## 1. Objetivo

Permitir crear, organizar, asignar y hacer seguimiento a rutinas de entrenamiento personalizadas por miembro, detallando los ejercicios por día de la semana con sus series, repeticiones, tiempos de descanso y observaciones.

---

## 2. Alcance funcional

- Crear y editar rutinas de ejercicios asociadas a un miembro (nombre, objetivo, nivel, fechas de inicio/fin, observaciones y opcionalmente instructor responsable).
- Consultar el listado de rutinas filtrable por miembro, estado (`active`, `finished`) e instructor.
- Consultar el detalle semanal de una rutina agrupado por día de la semana (Lunes a Domingo).
- Agregar, editar y eliminar ejercicios dentro de una rutina indicando día de la semana, nombre del ejercicio, series, repeticiones, descanso en segundos, orden y observaciones.
- Activar o finalizar rutinas.

---

## 3. Usuarios y permisos (Roles)

| Rol | Rutinas (`workout_routines`) | Ejercicios de rutina (`routine_exercises`) |
| :--- | :--- | :--- |
| `admin` | CRUD completo, activar/finalizar | CRUD completo |
| `instructor` | CRUD completo, activar/finalizar | CRUD completo |
| `employee` | Lectura | Lectura |

---

## 4. Operaciones CRUD y acciones HTTP

| Acción (`?controller=routine&action=...`) | Método HTTP | Descripción |
| :--- | :--- | :--- |
| `index` | `GET` | Lista rutinas con filtros por miembro y estado |
| `show` | `GET` | Vista detallada de la rutina organizada de Lunes a Domingo (`id`) |
| `create` | `GET` | Formulario para crear cabecera de rutina |
| `store` | `POST` | Crea rutina en `workout_routines` |
| `edit` | `GET` | Formulario para editar cabecera de rutina (`id`) |
| `update` | `POST` | Actualiza cabecera de rutina |
| `toggleStatus` | `POST` | Cambia estado entre `active` y `finished` |
| `addExercise` | `POST` | Agrega un ejercicio en `routine_exercises` para la rutina |
| `editExercise` | `GET` | Formulario para editar ejercicio específico |
| `updateExercise` | `POST` | Actualiza ejercicio en `routine_exercises` |
| `deleteExercise` | `POST` | Elimina un ejercicio específico de la rutina (`POST` + CSRF) |

---

## 5. Reglas de negocio

1. **Asignación a miembro válido**: toda rutina debe asociarse a un miembro existente en `members` (para rutinas nuevas, el miembro debe estar `active`).
2. **Organización semanal estructurada**: cada ejercicio pertenece a un día de la semana (`1` = Lunes .. `7` = Domingo) y posee un orden de ejecución (`display_order`).
3. **Control de ciclo de vida**: una rutina `finished` puede consultarse como historial; al editar o agregar ejercicios se debe validar si la rutina está `active` (o reactivarla explícitamente).
4. **Integración con Instructores (sujeta a ADR-003)**:
   - Si se aprueba completar `instructors`, `workout_routines.instructor_id` referenciará `instructors(id) ON DELETE SET NULL` permitiendo asignar un entrenador responsable.
   - Si no se implementa `instructors`, la columna permanecerá omitida o reemplazada por texto opcional / usuario creador.
5. **Consistencia de fechas**: si se indica `end_date`, debe cumplir `end_date >= start_date`.

---

## 6. Validaciones (Servidor obligatorio)

- **Cabecera (`workout_routines`)**:
  - `member_id`: entero positivo existente en `members`.
  - `instructor_id`: opcional; si se envía, entero positivo existente y activo en `instructors`.
  - `name`: requerido, 2–120 caracteres.
  - `goal`: opcional, máximo 100 caracteres.
  - `level`: lista blanca `['beginner', 'intermediate', 'advanced']`.
  - `start_date`: formato `YYYY-MM-DD` válido; `end_date`: opcional y `>= start_date`.
  - `status`: lista blanca `['active', 'finished']`.
- **Detalle (`routine_exercises`)**:
  - `routine_id`: entero positivo existente.
  - `day_of_week`: entero entre `1` y `7`.
  - `exercise_name`: requerido, 2–120 caracteres.
  - `sets`: entero `> 0` (ej. 1–50).
  - `reps`: requerido, 1–30 caracteres (permite rangos como `10-12` o tiempos `45 seg`).
  - `rest_seconds`: entero `>= 0` (ej. 0–600).
  - `display_order`: entero `> 0`.
- Verificación obligatoria de método `POST` y token CSRF en todas las mutaciones.

---

## 7. Relaciones con módulos existentes

- **`members`**: relación `1:N` hacia `workout_routines(member_id)` (`ON DELETE RESTRICT`).
- **`instructors`** *(condicional a ADR-003)*: relación `1:N` opcional hacia `workout_routines(instructor_id)` (`ON DELETE SET NULL`).

---

## 8. Diseño de datos

### Tablas propuestas

#### `workout_routines`
- **PK**: `id SERIAL PRIMARY KEY`
- **FKs**:
  - `member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE RESTRICT`
  - `instructor_id INTEGER NULL REFERENCES instructors(id) ON DELETE SET NULL` *(según ADR-003)*
- **Campos**: `name VARCHAR(120) NOT NULL`, `goal VARCHAR(100)`, `level VARCHAR(20) NOT NULL DEFAULT 'beginner'`, `start_date DATE NOT NULL DEFAULT CURRENT_DATE`, `end_date DATE`, `status VARCHAR(20) NOT NULL DEFAULT 'active'`, `notes TEXT`, `created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`, `updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`.
- **Restricciones**: `CHECK (level IN ('beginner', 'intermediate', 'advanced'))`, `CHECK (status IN ('active', 'finished'))`, `CHECK (end_date IS NULL OR end_date >= start_date)`.
- **Índices**: `idx_workout_routines_member_status (member_id, status)`.

#### `routine_exercises`
- **PK**: `id SERIAL PRIMARY KEY`
- **FK**: `routine_id INTEGER NOT NULL REFERENCES workout_routines(id) ON DELETE CASCADE`
- **Campos**: `day_of_week SMALLINT NOT NULL`, `exercise_name VARCHAR(120) NOT NULL`, `sets INTEGER NOT NULL`, `reps VARCHAR(30) NOT NULL`, `rest_seconds INTEGER NOT NULL DEFAULT 60`, `display_order INTEGER NOT NULL DEFAULT 1`, `notes TEXT`.
- **Restricciones**: `CHECK (day_of_week BETWEEN 1 AND 7)`, `CHECK (sets > 0)`, `CHECK (rest_seconds >= 0)`, `CHECK (display_order > 0)`.
- **Índices**: `idx_routine_exercises_routine_day (routine_id, day_of_week, display_order)`.

---

## 9. Estructura MVC

- **Controlador**: `controllers/RoutineController.php` (`class RoutineController`).
- **Modelos**:
  - `models/WorkoutRoutine.php` (`class WorkoutRoutine`): CRUD de cabeceras, filtros por miembro/estado, cambio de estado.
  - `models/RoutineExercise.php` (`class RoutineExercise`): CRUD de ejercicios y consulta agrupada/ordenada por día de semana.
- **Vistas**:
  - `views/routines/index.php` (listado de rutinas con filtros y badges de estado).
  - `views/routines/create.php` (crear rutina).
  - `views/routines/edit.php` (editar cabecera de rutina).
  - `views/routines/show.php` (vista semanal Lunes–Domingo con tabla de ejercicios y formulario para agregar/eliminar ejercicios vía `POST`).
  - `views/routines/edit_exercise.php` (edición de un ejercicio puntual).

---

## 10. Casos de uso principales

1. **CU-RUT-01**: El instructor crea una rutina "Hipertrofia 4 días" para un miembro activo.
2. **CU-RUT-02**: El instructor añade ejercicios al Lunes (Press banca: 4 series, 8–10 reps, 90 s descanso) y al Miércoles (Sentadilla: 4 series, 10 reps, 120 s descanso).
3. **CU-RUT-03**: El empleado o instructor consulta la vista semanal de la rutina del miembro.
4. **CU-RUT-04**: El instructor finaliza la rutina al concluir el ciclo y crea una nueva rutina activa.

---

## 11. Casos de prueba

| ID | Escenario | Resultado esperado |
| :--- | :--- | :--- |
| **CP-RUT-01** | Crear rutina válida con rol `instructor` | Guarda en `workout_routines` con `status = 'active'`. |
| **CP-RUT-02** | Agregar ejercicio con `day_of_week = 8` o `sets = 0` o `rest_seconds = -10` | Rechaza con errores de validación sin insertar. |
| **CP-RUT-03** | Consultar detalle `show` con ejercicios en varios días | Muestra ejercicios agrupados correctamente de Lunes (1) a Domingo (7) ordenados por `display_order`. |
| **CP-RUT-04** | Finalizar rutina (`POST` + CSRF) | Cambia `status` a `finished` conservando todos sus ejercicios en historial. |
| **CP-RUT-05** | Intentar crear o editar rutina con rol `employee` | Servidor responde `HTTP 403 Forbidden`. |
| **CP-RUT-06** | Eliminar ejercicio mediante `GET` | Servidor responde `HTTP 405 Method Not Allowed`. |
| **CP-RUT-07** | Insertar texto con etiquetas `<script>` en `notes` o `exercise_name` | Se almacena textualmente y se renderiza escapado en la vista SSR (sin ejecución JS). |
