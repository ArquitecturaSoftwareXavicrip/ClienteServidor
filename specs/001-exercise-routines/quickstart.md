# Guía de Validación Rápida (Quickstart): Gestión de Rutinas de Ejercicios

**Feature**: `001-exercise-routines` | **Fecha**: 2026-12-12 | **Referencias**: [data-model.md](data-model.md), [contracts/http-routes.md](contracts/http-routes.md)

Esta guía permite verificar de extremo a extremo el funcionamiento, la integridad de datos y las puertas DevSecOps del módulo de **Rutinas de Ejercicios** tras completar la implementación.

---

## 1. Prerrequisitos

- PHP 7.4+ (recomendado PHP 8.1) con extensiones `pdo` y `pdo_pgsql`.
- PostgreSQL 12+ (recomendado PostgreSQL 14) en ejecución y base `gimnasio_db` configurada en [config/database.php](../../config/database.php).
- Opcional para análisis local: `composer install` (habilita `phpcs` y `phpstan`).

---

## 2. Preparación de Base de Datos e Idempotencia

Ejecuta `database/schema.sql` **dos veces consecutivas** para validar creación de tablas, restricciones y siembra idempotente ([data-model.md](data-model.md)):

```bash
psql -U postgres -d gimnasio_db -f database/schema.sql
psql -U postgres -d gimnasio_db -f database/schema.sql
```

**Resultado esperado**:
- Ambas ejecuciones finalizan sin errores.
- Existen las tablas `routines` y `routine_exercises` además de `members`, `classes`, `membership_types` y `payments`.
- Se mantienen exactamente 3 rutinas iniciales y 9 ejercicios iniciales (sin duplicación tras la segunda ejecución).

---

## 3. Iniciar la Aplicación

Desde la raíz del repositorio:

```bash
./run.sh
# o manualmente:
cd public && php -S localhost:8000
```

Accede en el navegador a `http://localhost:8000/index.php`.

---

## 4. Escenarios de Validación End-to-End

### Escenario A — Navegación, Listado y Creación (US1)
1. Haz clic en **"Rutinas"** en la barra superior (`/index.php?controller=routine&action=index`).
2. Verifica que aparecen las 3 rutinas iniciales con su objetivo, dificultad, duración, frecuencia, miembro asignado (`"General"` o `"Juan Pérez"`), conteo de ejercicios (`3`) y estado (`"Activa"`).
3. Haz clic en **"➕ Nueva Rutina"**, completa datos válidos (ej. *"Core Express"*, objetivo `Resistencia`, dificultad `Principiante`, duración `25`, frecuencia `Martes y Jueves`) y guarda.
4. **Esperado**: Redirige al listado con alerta de éxito y la nueva rutina aparece en `"Activa"` con `0` ejercicios.
5. Intenta crear otra rutina enviando nombre con espacios en blanco o duración `0` / `400`.
6. **Esperado**: Permanece en el formulario, muestra errores por campo y conserva los demás valores ingresados.

### Escenario B — Gestión de Ejercicios en Detalle (US3)
1. En el listado, entra a **"Ver Ejercicios"** (detalle) de *"Core Express"* (`/index.php?controller=routine&action=show&id=...`).
2. Verifica el mensaje de rutina sin ejercicios aún e inicia **"➕ Agregar Ejercicio"**.
3. Agrega 2 ejercicios válidos (ej. orden `2` primero y orden `1` después) y observa que el detalle los muestra ordenados (`1`, luego `2`).
4. Edita uno de los ejercicios cambiando series y descanso, guarda y confirma el cambio en el detalle.
5. Elimina uno de los ejercicios confirmando el diálogo; verifica que solo ese ejercicio desaparece y el contador del listado pasa a `1`.

### Escenario C — Edición, Eliminación en Cascada y Preservación al Borrar Miembro (US2 y Edge Cases)
1. Edita una rutina cambiando su estado a `"Inactiva"` y asignándola a un miembro existente; verifica el cambio en el listado.
2. Crea un miembro temporal de prueba, asígnale una rutina y luego elimina ese miembro desde el módulo **"Miembros"**.
3. **Esperado (`SC-004`)**: Vuelve a **"Rutinas"** y confirma que la rutina sigue existiendo con asignación `"General"`.
4. Elimina una rutina que contenga ejercicios confirmando el diálogo.
5. **Esperado (`SC-005`)**: La rutina desaparece del listado y sus registros dejan de existir en `routine_exercises` (0 huérfanos).

### Escenario D — Filtros y Casos Límite (US4 y Seguridad)
1. En `/index.php?controller=routine&action=index`, filtra por dificultad `Principiante`, estado `Activa` y/o miembro asignado (`General` o un miembro concreto).
2. Aplica una combinación sin resultados y verifica el mensaje de estado vacío + acción **"Limpiar filtros"**.
3. Prueba acceder a `action=show&id=999999`, `action=edit&id=999999` o `action=deleteExercise&id=999999`.
4. **Esperado**: Redirige al listado con alerta `"Registro no encontrado"`.
5. Crea o edita una rutina con `<script>alert('xss')</script>` en el nombre o descripción y verifica que se renderiza literalmente como texto plano sin ejecutarse.

---

## 5. Puertas de Calidad y DevSecOps (CI/CD)

Ejecuta las mismas verificaciones de [.github/workflows/ci-cd.yml](../../.github/workflows/ci-cd.yml):

```bash
# 1. Sintaxis PHP en todo el proyecto
find . -name "*.php" -not -path "./vendor/*" -exec php -l {} \;

# 2. Estándar PSR-12 y análisis estático PHPStan nivel 5 (si vendor/ está instalado)
composer lint
composer analyse

# 3. Reglas de seguridad estática del pipeline
grep -rnE "eval\(|exec\(|system\(|shell_exec\(|passthru\(" --include="*.php" models/ controllers/ views/ public/
grep -rn "->query(" --include="*.php" models/Routine*.php controllers/RoutineController.php
grep -rn "echo.*\$" --include="*.php" views/routines/ views/layouts/header.php | grep -v "htmlspecialchars"
```

**Resultado esperado**: Cero errores de sintaxis, cero hallazgos de `phpcs`/`phpstan` y cero coincidencias en los chequeos grep de seguridad.
