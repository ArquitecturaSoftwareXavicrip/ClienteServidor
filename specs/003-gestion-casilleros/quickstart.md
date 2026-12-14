# Guía de Validación Rápida (Quickstart): Gestión de Casilleros

**Feature**: `003-gestion-casilleros` | **Fecha**: 2026-12-14 | **Referencias**: [data-model.md](data-model.md), [contracts/http-routes.md](contracts/http-routes.md)

---

## 1. Prerrequisitos

- PHP 7.4+ con `pdo` y `pdo_pgsql`; PostgreSQL 12+ con la base `gimnasio_db`.
- Alternativa: `docker compose up --build` (cliente en `:8082`, servidor en `:8000`). Si la BD ya existía, recrear el volumen (`docker compose down -v`) porque `schema.sql` solo se ejecuta al inicializar.

## 2. Base de datos e idempotencia

```bash
psql -U postgres -d gimnasio_db -f database/schema.sql
psql -U postgres -d gimnasio_db -f database/schema.sql
```

**Esperado**: ambas ejecuciones sin errores; tabla `lockers` presente; exactamente 9 casilleros; trigger `trg_release_lockers_on_member_delete` presente.

```sql
SELECT COUNT(*) FROM lockers;                                  -- 9
SELECT COUNT(*) FROM lockers WHERE status = 'occupied';        -- 1
SELECT tgname FROM pg_trigger WHERE tgname = 'trg_release_lockers_on_member_delete';
```

## 3. Iniciar la aplicación

```bash
./run.sh      # o: cd public && php -S localhost:8000
```

## 4. Escenarios E2E

| # | Pasos | Resultado esperado |
|---|-------|--------------------|
| 1 | Menú → **Casilleros** | Listado de 9 casilleros con estado, miembro y fecha |
| 2 | Crear `C-01`, `Zona B` | Aparece `Disponible`, mensaje de creación |
| 3 | Crear `c-01` (otro caso) | Error "Ya existe un casillero con ese número", datos conservados |
| 4 | Crear con número vacío / ubicación inválida (manipulando el HTML) | Errores por campo, sin guardar |
| 5 | Asignar `A-01` a un miembro activo | `Ocupado`, miembro y fecha de hoy |
| 6 | Asignar un segundo casillero a ese miembro | Rechazo; el selector ya no lo ofrece y el servidor lo bloquea si se fuerza el POST |
| 7 | Asignar `A-02` (ocupado) o `A-03` (mantenimiento) | Redirección con "no está disponible" |
| 8 | Liberar `A-01` (confirmar) | `Disponible`, sin miembro ni fecha |
| 9 | Editar `A-02` (ocupado): cambiar ubicación | Se guarda; estado no editable |
| 10 | POST manipulado `status=maintenance` sobre ocupado | Rechazado |
| 11 | Editar un disponible → `Mantenimiento` y de vuelta | Se guarda |
| 12 | Eliminar casillero ocupado | Error "libérelo primero" |
| 13 | Eliminar casillero disponible (confirmar) | Desaparece, mensaje de eliminación |
| 14 | Filtros: estado, ubicación, miembro, combinados, sin resultados, limpiar | Solo coincidentes; mensaje vacío con "Limpiar filtros" |
| 15 | Eliminar el miembro dueño de `A-02` desde **Miembros** | `A-02` queda `Disponible` sin miembro; el miembro se elimina sin error |
| 16 | `?controller=locker&action=edit&id=99999` | Redirección con "Registro no encontrado" |
| 17 | `GET ?controller=locker&action=delete&id=1` | No elimina; redirige a `index` |
| 18 | Crear número `<b>x</b>` | Se muestra como texto plano, sin negrita |

Coherencia (SC-004), debe devolver 0:

```sql
SELECT COUNT(*) FROM lockers
WHERE (status = 'occupied') <> (member_id IS NOT NULL);
```

## 5. Puertas de calidad (CI/CD)

```bash
find controllers models config public views -name "*.php" -exec php -l {} \;
composer lint && composer analyse
grep -rn -- "->query(" models/Locker.php controllers/LockerController.php   # sin resultados
```

Revisar además que cada `echo` de variable en `views/lockers/*.php` use `htmlspecialchars` en la misma línea.
