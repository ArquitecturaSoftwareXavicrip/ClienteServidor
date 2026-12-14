# Contrato de Rutas HTTP e Interfaz Cliente-Servidor: Gestión de Alimentación

**Feature**: `004-gestion-alimentacion` | **Fecha**: 2026-12-14 | **Base**: [spec.md](spec.md), [data-model.md](data-model.md)

Todas las peticiones del **CLIENTE** entran por `public/index.php` con `?controller=diet&action=<accion>` y las atiende en el **SERVIDOR** `DietController`.

---

## 1. Integración con Layout y Navegación

- **Menú y permisos**: el menú se genera por rol a partir de `Role::AVAILABLE_MODULES` (`models/Role.php`). El módulo se registra con `'diet' => 'Alimentación'`; solo los roles con el permiso `diet` (el Administrador, `*`) ven el enlace y pueden usar las rutas `?controller=diet`. Sin sesión, el router redirige al login.
- **Mensajes globales** ya existentes (se reutilizan): `success=created|updated|deleted`, `error=not_found|delete_failed`. No se requieren mensajes nuevos.
- **Visibilidad**: solo las acciones de la tabla siguiente son `public`; los auxiliares (`validatePlan`, `buildWeeklyGrid`, `redirect`, ...) son `private`.

---

## 2. Endpoints de `DietController`

### 2.1. Planes

| Método | URL (`/index.php?controller=diet&...`) | Entrada | Comportamiento del SERVIDOR | Respuesta al CLIENTE |
|--------|----------------------------------------|---------|-----------------------------|----------------------|
| `GET` | `action=index` | `goal` (catálogo), `status` (`active`\|`inactive`), `member_id` (`general` \| ID) — opcionales | Normaliza filtros contra valores permitidos; consulta planes con `member_name` y `meal_count`; carga miembros | `views/diet/index.php` |
| `GET` | `action=create` | — | Defaults (`status=active`), `$errors=[]`, carga miembros | `views/diet/create.php` |
| `POST` | `action=store` | `name`, `goal`, `daily_calories`, `member_id`, `description`, `status` | `validatePlan()`; verifica miembro | **OK**: PRG `index&success=created`. **Error**: re-renderiza `create.php` con `$errors` y datos |
| `GET` | `action=show&id=` | `id` > 0 | Verifica plan; obtiene comidas; `buildWeeklyGrid()` | **Existe**: `views/diet/show.php`. **No**: `index&error=not_found` |
| `GET` | `action=edit&id=` | `id` > 0 | Verifica plan; carga miembros | **Existe**: `edit.php`. **No**: `index&error=not_found` |
| `POST` | `action=update` | `id`, `name`, `goal`, `daily_calories`, `member_id`, `description`, `status` | Verifica plan; `validatePlan()` | **OK**: PRG `index&success=updated`. **Error**: re-renderiza `edit.php`. **No existe**: `index&error=not_found` |
| `POST` | `action=delete` | `id` | Verifica plan; `DietPlan::delete()` (cascada de comidas) | **OK**: PRG `index&success=deleted`. **No existe**: `index&error=not_found`. **Fallo**: `index&error=delete_failed` |

### 2.2. Comidas del plan

| Método | URL | Entrada | Comportamiento del SERVIDOR | Respuesta al CLIENTE |
|--------|-----|---------|-----------------------------|----------------------|
| `GET` | `action=createMeal&plan_id=` (+ `day`, `meal_type` opcionales) | `plan_id` > 0 | Verifica plan; valida `day`/`meal_type` contra catálogos (inválidos se ignoran) para preseleccionar | **Existe**: `meal_create.php`. **No**: `index&error=not_found` |
| `POST` | `action=storeMeal` | `plan_id`, `day_of_week`, `meal_type`, `description`, `calories`, `notes` | Verifica plan; `validateMeal()` incluida unicidad; captura `23505` | **OK**: PRG `show&id={plan_id}&success=created`. **Error/duplicado**: re-renderiza `meal_create.php`. **Plan inexistente**: `index&error=not_found` |
| `GET` | `action=editMeal&id=` | `id` > 0 | Verifica comida y su plan | **Existe**: `meal_edit.php`. **No**: `index&error=not_found` |
| `POST` | `action=updateMeal` | `id`, `day_of_week`, `meal_type`, `description`, `calories`, `notes` | `plan_id` autoritativo desde BD; `validateMeal()` excluyendo la propia comida | **OK**: PRG `show&id={plan_id}&success=updated`. **Error**: re-renderiza `meal_edit.php`. **No existe**: `index&error=not_found` |
| `POST` | `action=deleteMeal` | `id` | Verifica comida; obtiene `plan_id` antes de borrar | **OK**: PRG `show&id={plan_id}&success=deleted`. **No existe**: `index&error=not_found`. **Fallo**: `show&id={plan_id}&error=delete_failed` |

---

## 3. Contrato de Seguridad y Presentación

1. **Método HTTP**: `store`, `update`, `delete`, `storeMeal`, `updateMeal` y `deleteMeal` verifican `REQUEST_METHOD === 'POST'`; ante `GET` redirigen a `index` sin modificar datos.
2. **SQL**: solo `prepare()` + `execute()`; cero `->query()` en `models/DietPlan.php`, `models/DietMeal.php` y `controllers/DietController.php`.
3. **Salida**: toda variable en `views/diet/*.php` pasa por `htmlspecialchars((string) ..., ENT_QUOTES, 'UTF-8')` en la misma línea del `echo` (regla del CI).
4. **Validación**: autoritativa en servidor; `maxlength`/`required` son solo ayuda de UX. Los formularios de filtro GET no usan `required`.
5. **PRG**: toda operación exitosa termina en redirección.
6. **Separación Cliente-Servidor**: las vistas no contienen SQL ni reglas de negocio; el cuadro semanal y los totales llegan calculados por el servidor.
7. **Layout responsivo**: el cuadro semanal va dentro de `.table-scroll` para no desbordar en pantallas estrechas.
