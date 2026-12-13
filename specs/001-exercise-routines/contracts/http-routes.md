# Contrato de Rutas HTTP e Interfaz Cliente-Servidor: Gestión de Rutinas de Ejercicios

**Feature**: `001-exercise-routines` | **Fecha**: 2026-12-12 | **Base**: [spec.md](spec.md), [data-model.md](data-model.md)

Todas las peticiones HTTP del **CLIENTE** ingresan por el router frontal `public/index.php` mediante `?controller=routine&action=<accion>` y son atendidas en el **SERVIDOR** por `RoutineController`.

---

## 1. Integración con Layout y Navegación Global

- **Menú principal** (`views/layouts/header.php`):
  - Enlace agregado: `<a href="/index.php?controller=routine&action=index" class="nav-link">Rutinas</a>`
- **Mensajes globales** (`views/layouts/header.php`, ya existentes):
  - `?success=created` -> `"Registro creado exitosamente"`
  - `?success=updated` -> `"Registro actualizado exitosamente"`
  - `?success=deleted` -> `"Registro eliminado exitosamente"`
  - `?error=not_found` -> `"Registro no encontrado"`
  - `?error=delete_failed` -> `"Error al eliminar el registro"`

---

## 2. Endpoints HTTP del Controlador `RoutineController`

### 2.1. Gestión de Rutinas

| Método | URL (`/index.php?controller=routine&...`) | Entrada (GET / POST) | Comportamiento del SERVIDOR | Respuesta al CLIENTE |
|--------|-------------------------------------------|----------------------|-----------------------------|----------------------|
| `GET` | `action=index` (y filtros opcionales) | `GET`: `difficulty` (opcional), `status` (opcional: `'active'` \| `'inactive'`), `member_id` (opcional: `'general'` \| ID entero) | Valida/normaliza filtros permitidos; consulta rutinas con conteo de ejercicios (`exercise_count`) y nombre del miembro; carga lista de miembros para el selector de filtro | Renderiza `views/routines/index.php` |
| `GET` | `action=create` | — | Carga lista de miembros activos/registrados; inicializa `$errors = []` y `$routine` con defaults (`status = 'active'`) | Renderiza `views/routines/create.php` |
| `POST` | `action=store` | `POST`: `name`, `goal`, `difficulty`, `duration_minutes`, `frequency`, `member_id`, `description`, `status` | Valida campos en `validateRoutine()`. Si `member_id` no está vacío, verifica existencia en `members`. Si válido, inserta en `routines` | **Válido**: Redirección PRG `Location: /index.php?controller=routine&action=index&success=created`<br>**Inválido**: Re-renderiza `views/routines/create.php` con `$errors` y datos enviados preservados |
| `GET` | `action=show&id={id}` | `GET`: `id` (entero > 0) | Verifica que `id` sea numérico y exista la rutina; obtiene ejercicios ordenados por `exercise_order ASC, id ASC` | **Existe**: Renderiza `views/routines/show.php`<br>**No existe/inválido**: Redirección `/index.php?controller=routine&action=index&error=not_found` |
| `GET` | `action=edit&id={id}` | `GET`: `id` (entero > 0) | Verifica existencia de rutina y carga lista de miembros | **Existe**: Renderiza `views/routines/edit.php`<br>**No existe/inválido**: Redirección `/index.php?controller=routine&action=index&error=not_found` |
| `POST` | `action=update` | `POST`: `id`, `name`, `goal`, `difficulty`, `duration_minutes`, `frequency`, `member_id`, `description`, `status` | Verifica existencia de rutina por `id`; valida campos con `validateRoutine()` | **Válido**: Actualiza en `routines` y redirige PRG `/index.php?controller=routine&action=index&success=updated`<br>**Inválido**: Re-renderiza `views/routines/edit.php` con `$errors` y datos enviados combinados (conservando `id`)<br>**No existe**: Redirección `index&error=not_found` |
| `GET` | `action=delete&id={id}` | `GET`: `id` (entero > 0) | Verifica existencia de rutina; ejecuta `Routine::delete($id)` (PostgreSQL borra ejercicios en cascada) | **Éxito**: PRG `/index.php?controller=routine&action=index&success=deleted`<br>**No existe**: `index&error=not_found`<br>**Fallo**: `index&error=delete_failed` |

### 2.2. Gestión de Ejercicios dentro de una Rutina

| Método | URL (`/index.php?controller=routine&...`) | Entrada (GET / POST) | Comportamiento del SERVIDOR | Respuesta al CLIENTE |
|--------|-------------------------------------------|----------------------|-----------------------------|----------------------|
| `GET` | `action=createExercise&routine_id={routine_id}` | `GET`: `routine_id` (entero > 0) | Verifica que la rutina padre exista; calcula siguiente orden sugerido (`count + 1`) | **Existe rutina**: Renderiza `views/routines/exercise_create.php`<br>**No existe**: Redirección `/index.php?controller=routine&action=index&error=not_found` |
| `POST` | `action=storeExercise` | `POST`: `routine_id`, `name`, `muscle_group`, `sets`, `reps`, `rest_seconds`, `exercise_order`, `notes` | Verifica existencia de rutina padre; valida campos con `validateExercise()` | **Válido**: Inserta en `routine_exercises`; PRG `/index.php?controller=routine&action=show&id={routine_id}&success=created`<br>**Inválido**: Re-renderiza `views/routines/exercise_create.php` con `$errors` y datos preservados<br>**Rutina inexistente**: `index&error=not_found` |
| `GET` | `action=editExercise&id={id}` | `GET`: `id` (entero > 0) | Verifica existencia del ejercicio y de su rutina padre | **Existe**: Renderiza `views/routines/exercise_edit.php`<br>**No existe**: Redirección `/index.php?controller=routine&action=index&error=not_found` |
| `POST` | `action=updateExercise` | `POST`: `id`, `routine_id`, `name`, `muscle_group`, `sets`, `reps`, `rest_seconds`, `exercise_order`, `notes` | Verifica existencia del ejercicio por `id` (resuelve `routine_id` autoritativo desde BD); valida con `validateExercise()` | **Válido**: Actualiza en `routine_exercises`; PRG `/index.php?controller=routine&action=show&id={routine_id}&success=updated`<br>**Inválido**: Re-renderiza `views/routines/exercise_edit.php` con `$errors` y datos enviados preservados<br>**No existe**: `index&error=not_found` |
| `GET` | `action=deleteExercise&id={id}` | `GET`: `id` (entero > 0) | Verifica existencia del ejercicio; obtiene `routine_id` antes de eliminar; ejecuta `RoutineExercise::delete($id)` | **Éxito**: PRG `/index.php?controller=routine&action=show&id={routine_id}&success=deleted`<br>**No existe**: `index&error=not_found`<br>**Fallo**: `show&id={routine_id}&error=delete_failed` |

---

## 3. Contrato de Seguridad y Presentación (CLIENTE / SERVIDOR)

1. **Verificación de Método HTTP (`POST`)**: Las acciones mutadoras por formulario (`store`, `update`, `storeExercise`, `updateExercise`) MUST verificar `$_SERVER['REQUEST_METHOD'] === 'POST'`; ante una petición `GET` directa, redirigirán de forma limpia a `/index.php?controller=routine&action=index`.
2. **Sanitización XSS**: Toda variable PHP renderizada en `views/routines/*.php` MUST pasar por `htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8')`.
3. **Confirmación de Eliminación**: Los enlaces de borrado de rutina (`views/routines/index.php` y `views/routines/show.php`) y de ejercicio (`views/routines/show.php`) MUST incluir `onclick="return confirm('...')"` en el cliente.
4. **Consultas Seguras**: Ningún método de `Routine.php` o `RoutineExercise.php` usará `->query()` ni concatenará parámetros de usuario en SQL; todas las consultas usarán `prepare()` + `execute()` con parámetros enlazados.
5. **Estilos Responsivos**: Las vistas usarán las clases existentes (`.actions`, `.table`, `.form`, `.form-group`, `.form-actions`, `.btn`, `.badge`, `.error-message`) más clases específicas bien acotadas en `public/assets/css/style.css` para la barra de filtros (`.filter-form`) y la ficha de detalle (`.routine-summary`, `.detail-grid`, `.actions-inline`).
