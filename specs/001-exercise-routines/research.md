# Investigación Técnica y Decisiones de Diseño: Gestión de Rutinas de Ejercicios

**Feature**: `001-exercise-routines` | **Fecha**: 2026-12-12 | **Especificación**: [spec.md](spec.md)

Este documento consolida las decisiones técnicas y arquitectónicas para implementar el módulo de **Gestión de Rutinas de Ejercicios** preservando la arquitectura **Cliente-Servidor** y el patrón **MVC** puro definidos en [constitution.md](../../.specify/memory/constitution.md).

---

## 1. Controlador único (`RoutineController`) con dos modelos (`Routine` y `RoutineExercise`)

- **Decision**: Registrar una única entrada `'routine' => 'RoutineController'` en `public/index.php` y gestionar tanto las rutinas como sus ejercicios desde `controllers/RoutineController.php`, separando la capa de acceso a datos en `models/Routine.php` y `models/RoutineExercise.php` (reutilizando `models/Member.php` para listar y validar miembros).
- **Rationale**: Mantiene una única ruta lógica de módulo en el router y en el menú de navegación (`?controller=routine&action=...`), en total coherencia con `member`, `class` y `payment`, mientras aplica responsabilidad única en los modelos (cada entidad con su propio modelo PDO).
- **Alternatives considered**:
  - *Dos controladores separados (`RoutineController` y `RoutineExerciseController`)*: Descartado porque fragmentaría un módulo cohesivo en dos entradas artificiales en `public/index.php` y complicaría la navegación sin beneficio funcional.
  - *Un solo modelo monolítico `Routine.php` para rutinas y ejercicios*: Descartado para mantener consultas SQL limpias, métodos breves y separación clara de entidades.

## 2. Integridad referencial en PostgreSQL (`ON DELETE SET NULL` y `ON DELETE CASCADE`)

- **Decision**: Definir en `database/schema.sql` dos restricciones de clave foránea explícitas:
  - `routines.member_id REFERENCES members(id) ON DELETE SET NULL`
  - `routine_exercises.routine_id REFERENCES routines(id) ON DELETE CASCADE`
- **Rationale**: Garantiza de forma atómica a nivel del motor PostgreSQL los requisitos `FR-012` / `SC-004` (preservar rutinas como `"General"` cuando se elimina un miembro) y `FR-007` / `SC-005` (eliminar automáticamente todos los ejercicios asociados al borrar una rutina, evitando registros huérfanos).
- **Alternatives considered**:
  - *Limpieza manual desde el controlador PHP antes de `delete()`*: Descartado porque sin una transacción explícita ante cada borrado en otros controladores (como `MemberController::delete()`) existiría riesgo de dejar referencias rotas o registros huérfanos. Además, `MemberController` no tendría que modificarse para preservar rutinas.

## 3. Datos semilla idempotentes sin restricción artificial de unicidad en `routines.name`

- **Decision**: No imponer `UNIQUE(name)` sobre la tabla `routines`, permitiendo que distintos miembros puedan tener rutinas con nombres similares o iguales (por ejemplo, `"Hipertrofia Tren Superior"`). En `database/schema.sql`, insertar las 3 rutinas iniciales y sus 9 ejercicios de ejemplo mediante sentencias `INSERT INTO ... SELECT ... WHERE NOT EXISTS (...)` resolviendo el `member_id` de ejemplo por `email` (`juan.perez@email.com`), en lugar de asumir IDs secuenciales fijos.
- **Rationale**: Cumple con el Principio IV (idempotencia estricta al ejecutar `database/schema.sql` múltiples veces en local y CI con PostgreSQL 14) y con `FR-014` sin restringir la creación legítima de rutinas homónimas por el usuario.
- **Alternatives considered**:
  - *Agregar `UNIQUE(name)` y usar `ON CONFLICT (name) DO NOTHING`*: Descartado porque impediría crear rutinas personalizadas con el mismo nombre para diferentes miembros.
  - *Asumir `member_id = 1` en el `INSERT`*: Descartado porque en bases con datos previos o secuencias alteradas el ID `1` podría no existir o corresponder a otro registro.

## 4. Cumplimiento estricto de reglas estáticas del pipeline DevSecOps

- **Decision**:
  - En `models/Routine.php` y `models/RoutineExercise.php`, ejecutar **todas** las consultas SQL mediante `$this->db->prepare()` + `$stmt->execute()`, evitando `->query(...)` incluso cuando no haya parámetros.
  - En `views/routines/*.php`, sanitizar **toda** salida dinámica que involucre variables PHP (`$`) con `htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8')`, evitando cualquier `echo ... $var` sin `htmlspecialchars`.
  - Cumplir con PSR-12 (`.phpcs.xml`) y PHPStan nivel 5 (`phpstan.neon`) añadiendo anotaciones PHPDoc claras y tipado compatible con PHP 7.4+ (CI en PHP 8.1).
- **Rationale**: Satisface los Principios III y V de la constitución y pasa sin falsos positivos ni fallos las verificaciones de `.github/workflows/ci-cd.yml` (líneas 92–108: detección de `->query(` en `models/` y `controllers/` y detección de `echo.*$` sin `htmlspecialchars` en `views/`).
- **Alternatives considered**:
  - *Reutilizar `$this->db->query()` como en modelos anteriores (`Member::getAll()`)*: Descartado porque la regla grep de `ci-cd.yml` falla cuando detecta `->query(` en `models/` o `controllers/`.

## 5. Preservación de valores en formularios ante errores de validación (`FR-005`)

- **Decision**: En `RoutineController::store()`, `RoutineController::update()`, `RoutineController::storeExercise()` y `RoutineController::updateExercise()`, cuando `validateRoutine()` o `validateExercise()` devuelva errores, fusionar los valores enviados en `$_POST` sobre los datos actuales del registro (conservando `id` y `routine_id`) antes de renderizar la vista del formulario.
- **Rationale**: Cumple de manera exacta con `FR-005` y `SC-002` (mantener los datos introducidos por el usuario cuando falla la validación), evitando la pérdida de edición que ocurriría si `update()` recargara exclusivamente desde base de datos.
- **Alternatives considered**:
  - *Recargar el registro original desde BD en `update()` como hace `MemberController::update()`*: Descartado porque sobrescribe en pantalla lo que el usuario estaba editando y viola `FR-005`.

## 6. Filtrado mediante formulario `GET` y compatibilidad con `public/assets/js/main.js`

- **Decision**: Implementar el filtro de rutinas en `views/routines/index.php` con un formulario `method="GET"` apuntando a `/index.php`, incluyendo `<input type="hidden" name="controller" value="routine">` y `<input type="hidden" name="action" value="index">`, sin colocar atributo `required` en los `<select>` de filtro (`difficulty`, `status`, `member_id`), y ofreciendo un enlace rápido `"Limpiar filtros"` hacia `/index.php?controller=routine&action=index`.
- **Rationale**: Mantiene la arquitectura Cliente-Servidor pura sin introducir endpoints JSON ni lógica JS compleja; permite recargar o compartir URLs filtradas; y evita que el listener global de `public/assets/js/main.js` (que valida campos `[required]` en cualquier `<form>`) bloquee búsquedas con filtros vacíos.
- **Alternatives considered**:
  - *Filtrado por JavaScript en cliente o API REST separada*: Descartado porque ocultaría la paginación/consulta en el servidor o introduciría un patrón ajeno al proyecto.

## 7. Convención de valores para estado y catálogos cerrados

- **Decision**:
  - `routines.status`: Almacenar `'active'` / `'inactive'` en PostgreSQL (coherente con `members.status` y las clases CSS `.badge-success` / `.badge-warning`), mostrando las etiquetas `"Activa"` / `"Inactiva"` en las vistas del cliente.
  - `routines.goal`, `routines.difficulty` y `routine_exercises.muscle_group`: Almacenar y validar los valores exactos en español definidos en `spec.md` mediante constantes de clase en los modelos y restricciones `CHECK` en PostgreSQL:
    - `goal`: `'Fuerza'`, `'Hipertrofia'`, `'Pérdida de peso'`, `'Resistencia'`, `'Flexibilidad'`, `'General'`
    - `difficulty`: `'Principiante'`, `'Intermedio'`, `'Avanzado'`
    - `muscle_group`: `'Pecho'`, `'Espalda'`, `'Piernas'`, `'Hombros'`, `'Brazos'`, `'Core'`, `'Cardio'`, `'Cuerpo completo'`
- **Rationale**: Mantiene coherencia visual y estructural con `members` para el estado y elimina traducciones intermedias innecesarias en los catálogos visibles del dominio.
- **Alternatives considered**:
  - *Tablas catálogo adicionales (`goals`, `difficulties`, `muscle_groups`)*: Descartado por sobreingeniería para catálogos cerrados y estables en una primera versión educativa.

## 8. Entorno de verificación local y CI

- **Decision**: Dado que en el entorno local actual no están instalados `php`, `psql` ni `composer`, la validación automatizada ejecutable se apoyará en los comandos de `quickstart.md` para entornos con PHP 7.4+/8.1 y PostgreSQL 12+/14 (local o en GitHub Actions `.github/workflows/ci-cd.yml`), complementada con verificaciones estáticas por inspección de patrones de seguridad y sintaxis.
- **Rationale**: Documenta explícitamente las condiciones del entorno sin bloquear el diseño ni inventar ejecuciones no realizadas.
- **Alternatives considered**: Ninguna; restricción propia del entorno de trabajo.
