# Plan de implementación: Rutinas y seguimiento

**Spec**: [spec.md](spec.md) · **Rama**: `feature/modulo-rutinas` · **Fecha**: 2026-12-12

## Contexto técnico

PHP 8.1 MVC sin framework, PostgreSQL 14, sin dependencias nuevas de producción. PHPUnit 9.6 para
pruebas. Dos nodos con Docker: CLIENTE (Nginx) y SERVIDOR (Apache + PHP), base en red interna.

```
Navegador -> CLIENTE 172.30.0.20 -> SERVIDOR 172.30.0.10 -> PostgreSQL (red interna)
     \-> fotos: raw.githubusercontent.com (URL fijada a un commit)
```

## Estructura

```
controllers/SecureController.php      base: sesión, CSRF, POST obligatorio, validar enteros
controllers/ExerciseController.php    catálogo y ficha                       (US1)
controllers/RoutineController.php     rutina y plan semanal                  (US2)
controllers/AssignmentController.php  asignar a miembros                     (US3)
controllers/WorkoutController.php     registro, historial y progreso         (US4)
models/{Exercise,Routine,Assignment,Workout}.php
views/{exercises,routines,assignments,workouts}/
database/data/exercises.json          copia de free-exercise-db (commit c8b21064)
database/build_exercises_sql.php      genera exercises_seed.sql a partir del JSON
database/exercises_seed.sql           carga idempotente del catálogo (generado y versionado)
```

## Modelo de datos

| Tabla | Columnas clave | Reglas en la base |
|---|---|---|
| `exercises` | name, muscle, equipment, instructions, image_1, image_2 | único por `lower(name)` |
| `routines` | name, goal, level | sin `member_id` |
| `routine_exercises` | routine_id, exercise_id, day (1-7), position, sets, reps, rest_seconds | único (rutina, día, ejercicio); ejercicio con `RESTRICT` |
| `routine_assignments` | routine_id, member_id, start_date, end_date | `end >= start`; sin cruces por miembro; rutina con `RESTRICT` |
| `workouts` | assignment_id, workout_date | único (asignación, fecha) |
| `workout_sets` | workout_id, exercise_id, sets, reps, weight | ejercicio con `RESTRICT` |

## Decisiones

1. **Cruce de fechas (FR-004)**: restricción `EXCLUDE` de PostgreSQL con `btree_gist`. Vale aunque
   dos peticiones lleguen a la vez; una comprobación solo en PHP no lo garantiza.
2. **Carga del catálogo por SQL**: `exercises_seed.sql` se ejecuta después de `schema.sql`, como
   segundo script de inicio en Docker y con `psql` en CI. Incluye la rutina de ejemplo, que así
   encuentra sus ejercicios. Criterio: tras `down -v` y `up`, hay 880 ejercicios y la rutina de
   ejemplo completa. Las fotos sí se piden en línea (FR-011).
6. **Validación del esquema**: `CREATE EXTENSION IF NOT EXISTS btree_gist` va antes de las tablas, y
   se prueba con `ON_ERROR_STOP=1`, porque el `psql` del pipeline no se detiene ante errores.
3. **Migración (FR-009)**: `schema.sql` sigue siendo idempotente. Los nombres escritos a mano pasan
   al catálogo, quedan en lunes y se enlazan; luego se retiran `name` y `routines.member_id`. La
   asignación que hubiera en `member_id` se pierde: no tiene fechas y no hay datos reales.
4. **Cumplimiento (FR-005)**: función pura en PHP, probada sin base de datos.
5. **Impresión**: reglas `@media print` en `style.css`, sin librerías.

## Seguridad y pipeline

- Consultas preparadas, `htmlspecialchars` en cada `echo`, POST con CSRF, validación en SERVIDOR.
- Las fotos solo se arman con la URL base fija más una ruta del catálogo importado; los ejercicios
  propios no aceptan URL.
- **Cambio en `ci-cd.yml`**: el job `unit-tests` necesita un servicio PostgreSQL para probar las
  reglas de la base, y se le quitan `|| true` y `continue-on-error` para que una prueba rota
  detenga el pipeline. Es el único cambio al pipeline del profesor.
- Falsos positivos conocidos: la búsqueda de `exec` marca `->execute()`; la revisión de `->query(`
  no funciona por cómo invoca `grep`. Se documentan, no se corrigen.

## Riesgos

| Riesgo | Mitigación |
|---|---|
| Sin internet en la demostración | La app funciona; las fotos muestran texto alternativo |
| Otros grupos tocan menú, router y `schema.sql` | Bloques propios al final; revisar al integrar |
| Sin inicio de sesión, cualquiera registra por otro | Limitación declarada en el spec |
