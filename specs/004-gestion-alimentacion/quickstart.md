# Guía de Validación Rápida (Quickstart): Gestión de Alimentación

**Feature**: `004-gestion-alimentacion` | **Fecha**: 2026-12-14 | **Referencias**: [data-model.md](data-model.md), [contracts/http-routes.md](contracts/http-routes.md)

---

## 1. Prerrequisitos

- PHP 7.4+ con `pdo` y `pdo_pgsql`; PostgreSQL 12+ con la base `gimnasio_db`.
- Con Docker: `docker compose up --build` (si el volumen `pgdata` ya existía, `docker compose down -v`, porque `schema.sql` solo corre al inicializar). Si el puerto 5432 del host está ocupado, levantar solo un Postgres de prueba en otro puerto y apuntar PHP con `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`.

## 2. Base de datos e idempotencia

```bash
psql -U postgres -d gimnasio_db -f database/schema.sql
psql -U postgres -d gimnasio_db -f database/schema.sql
```

**Esperado**: ambas ejecuciones sin errores; tablas `diet_plans` y `diet_meals`; sin duplicados tras la segunda.

```sql
SELECT COUNT(*) FROM diet_plans;   -- 3
SELECT COUNT(*) FROM diet_meals;   -- 12
```

## 3. Iniciar la aplicación

```bash
./run.sh      # o: cd public && php -S localhost:8000
```

## 4. Escenarios E2E

| # | Pasos | Resultado esperado |
|---|-------|--------------------|
| 1 | Menú → **Alimentación** | Listado de 3 planes con objetivo, meta, miembro/General, nº de comidas y estado |
| 2 | Crear plan válido (`Definición`, 1900 kcal, General) | Aparece en el listado con 0 comidas; mensaje de creación |
| 3 | Crear plan con nombre vacío, objetivo inválido y calorías `100` | Errores por campo, datos conservados, nada guardado |
| 4 | Abrir **Ver dieta** del plan sembrado `Pérdida de Peso Base` | Cuadro Lunes–Domingo; Lunes con 3 comidas, Martes con 2; totales por día y meta |
| 5 | Plan recién creado → detalle | 7 días vacíos, 0 kcal y mensaje para agregar la primera comida |
| 6 | Agregar comida desde una celda vacía (día y tipo preseleccionados) | Aparece en su celda; el total del día se actualiza |
| 7 | Agregar otra comida con el mismo plan, día y tipo | Rechazada: "Ese momento ya tiene una comida registrada" |
| 8 | Comida con descripción vacía, calorías `-1` o `6000` | Errores por campo |
| 9 | Editar una comida (cambiar calorías) | Cambio visible; otras comidas intactas |
| 10 | Editar una comida moviéndola a un día/tipo ya ocupado | Rechazada por duplicado; moverla a uno libre funciona |
| 11 | Eliminar una comida (confirmar) | Solo esa desaparece; total del día recalculado |
| 12 | Un día con total mayor que la meta | Total resaltado (`kcal-over`), el guardado no se bloquea |
| 13 | Editar plan: objetivo, miembro y estado `Inactivo` | Cambios en el listado |
| 14 | Eliminar plan con comidas (confirmar) | Plan y comidas desaparecen (0 huérfanas) |
| 15 | Filtros por objetivo, estado, miembro y `General`; combinados; sin resultados; limpiar | Solo coincidentes; mensaje vacío con "Limpiar filtros" |
| 16 | Eliminar el miembro dueño de `Volumen Limpio` desde **Miembros** | El plan sigue existiendo como "General" |
| 17 | `?controller=diet&action=show&id=99999` y `editMeal&id=abc` | Redirección con "Registro no encontrado" |
| 18 | `GET ?controller=diet&action=delete&id=1` y `deleteMeal&id=1` | No elimina; redirige a `index` |
| 19 | Nombre de plan `<b>x</b>` y comida `<script>x</script>` | Se muestran como texto plano |
| 20 | Dos `POST storeMeal` simultáneos del mismo día y tipo | Solo una comida creada |

Comprobaciones SQL:

```sql
-- Sin duplicados de momento (debe ser 0 filas)
SELECT plan_id, day_of_week, meal_type, COUNT(*) FROM diet_meals
GROUP BY 1,2,3 HAVING COUNT(*) > 1;
-- Sin comidas huérfanas (debe ser 0)
SELECT COUNT(*) FROM diet_meals m LEFT JOIN diet_plans p ON p.id = m.plan_id WHERE p.id IS NULL;
```

## 5. Puertas de calidad (CI/CD)

```bash
find controllers models config public views -name "*.php" -exec php -l {} \;
composer lint && composer analyse
grep -rn -- "->query(" models/DietPlan.php models/DietMeal.php controllers/DietController.php   # sin resultados
```

Revisar que cada `echo` de variable en `views/diet/*.php` use `htmlspecialchars` en la misma línea.
