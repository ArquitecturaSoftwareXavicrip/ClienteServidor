# Contrato de Rutas HTTP e Interfaz Cliente-Servidor: Gestión de Casilleros

**Feature**: `003-gestion-casilleros` | **Fecha**: 2026-12-14 | **Base**: [spec.md](spec.md), [data-model.md](data-model.md)

Todas las peticiones del **CLIENTE** entran por `public/index.php` con `?controller=locker&action=<accion>` y las atiende en el **SERVIDOR** `LockerController`.

---

## 1. Integración con Layout y Navegación

- **Menú** (`views/layouts/header.php`): `<a href="/index.php?controller=locker&action=index" class="nav-link">Casilleros</a>`
- **Mensajes globales** ya existentes: `success=created|updated|deleted`, `error=not_found|delete_failed`.
- **Mensajes nuevos** a añadir en `header.php`:
  - `success=assigned` → `"Casillero asignado exitosamente"`
  - `success=released` → `"Casillero liberado exitosamente"`
  - `error=locker_unavailable` → `"El casillero no está disponible"`
  - `error=locker_occupied` → `"No se puede completar: el casillero está ocupado. Libérelo primero"`
  - `error=release_failed` → `"El casillero ya estaba libre o no se pudo liberar"`

> Solo los métodos de acción son `public` en el controlador; los auxiliares son `private` (el router invoca cualquier método público).

---

## 2. Endpoints de `LockerController`

| Método | URL (`/index.php?controller=locker&...`) | Entrada | Comportamiento del SERVIDOR | Respuesta al CLIENTE |
|--------|------------------------------------------|---------|-----------------------------|----------------------|
| `GET` | `action=index` | `status` (`available`\|`occupied`\|`maintenance`), `location` (catálogo), `member_id` (entero) — todos opcionales | Normaliza filtros contra listas permitidas; consulta casilleros con `LEFT JOIN members`; carga miembros para el filtro | Renderiza `views/lockers/index.php` |
| `GET` | `action=create` | — | Inicializa `$locker` con defaults (`status=available`) y `$errors=[]` | `views/lockers/create.php` |
| `POST` | `action=store` | `locker_number`, `location`, `status` | `validateLocker()`; duplicado por validación y por `23505` | **OK**: PRG `index&success=created`. **Error**: re-renderiza `create.php` con `$errors` y datos |
| `GET` | `action=edit&id=` | `id` > 0 | Verifica existencia | **Existe**: `edit.php`. **No**: `index&error=not_found` |
| `POST` | `action=update` | `id`, `locker_number`, `location`, `status` | Verifica existencia; si `occupied` ignora `status`; si no, valida; unicidad excluyendo `id` | **OK**: PRG `index&success=updated`. **Error**: re-renderiza `edit.php`. **No existe**: `index&error=not_found` |
| `GET` | `action=assign&id=` | `id` > 0 | Verifica existencia y que esté `available`; carga miembros asignables | **OK**: `assign.php`. **No disponible**: `index&error=locker_unavailable`. **No existe**: `index&error=not_found` |
| `POST` | `action=storeAssignment` | `id`, `member_id` | Verifica existencia; valida miembro (existe, `active`, sin casillero); `Locker::assign()` atómico | **OK**: PRG `index&success=assigned`. **Error de campo**: re-renderiza `assign.php`. **Carrera/no disponible**: `index&error=locker_unavailable` |
| `POST` | `action=release` | `id` | Verifica existencia; `Locker::release()` condicionado a `occupied` | **OK**: PRG `index&success=released`. **Ya libre**: `index&error=release_failed`. **No existe**: `index&error=not_found` |
| `POST` | `action=delete` | `id` | Verifica existencia; `Locker::delete()` condicionado a `status <> 'occupied'` | **OK**: PRG `index&success=deleted`. **Ocupado**: `index&error=locker_occupied`. **No existe**: `index&error=not_found` |

---

## 3. Contrato de Seguridad y Presentación

1. **Método HTTP**: `store`, `update`, `storeAssignment`, `release` y `delete` verifican `REQUEST_METHOD === 'POST'`; si llega un `GET` redirigen a `index` sin modificar datos.
2. **SQL**: solo `prepare()` + `execute()`; cero `->query()` en `models/Locker.php` y `controllers/LockerController.php`.
3. **Salida**: toda variable en `views/lockers/*.php` pasa por `htmlspecialchars((string) ..., ENT_QUOTES, 'UTF-8')` en la misma línea del `echo` (regla del CI).
4. **Validación**: autoritativa en servidor; los atributos HTML (`maxlength`, `required`) son solo ayuda de UX. Los formularios de filtro GET no usan `required`.
5. **PRG**: toda operación exitosa termina en redirección `303/302` a `index` con `success=`.
6. **Separación Cliente-Servidor**: las vistas no contienen SQL ni reglas de negocio; el CSS añadido solo presenta (`.inline-form`).
