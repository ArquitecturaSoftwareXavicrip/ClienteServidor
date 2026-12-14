# Contrato de Rutas HTTP e Interfaz Cliente-Servidor: Gestión de Servicios del Gimnasio

**Feature**: `002-gym-services` | **Fecha**: 2026-12-14 | **Base**: [spec.md](spec.md), [data-model.md](data-model.md)

Todas las peticiones HTTP del **CLIENTE** ingresan por el router frontal `public/index.php` mediante `?controller=service&action=<accion>` y son procesadas en el **SERVIDOR** por `ServiceController`.

---

## 1. Integración con Layout y Navegación Global

- **Menú principal** (`views/layouts/header.php`):
  - Enlace agregado: `<a href="/index.php?controller=service&action=index" class="nav-link">Servicios</a>`
- **Mensajes globales** (`views/layouts/header.php`):
  - Existentes: `success=created|updated|deleted`, `error=not_found|delete_failed`
  - Nuevos agregados en `header.php`:
    - `error=service_has_requests` -> `"No se puede eliminar un servicio con contrataciones registradas. Cámbielo a No disponible."`
    - `error=service_unavailable` -> `"El servicio seleccionado no está disponible para nuevas contrataciones."`

---

## 2. Endpoints HTTP del Controlador `ServiceController`

### 2.1. Catálogo de Servicios

| Método | URL (`/index.php?controller=service&...`) | Entrada (GET / POST) | Comportamiento del SERVIDOR | Respuesta al CLIENTE |
|--------|-------------------------------------------|----------------------|-----------------------------|----------------------|
| `GET` | `action=index` (filtros opcionales) | `GET`: `category`, `status` (`'available'` \| `'unavailable'`), `search` (texto) | Normaliza filtros; consulta `Service::getAll($filters)` con conteo `request_count` | Renderiza `views/services/index.php` |
| `GET` | `action=create` | — | Inicializa `$service` con defaults (`status = 'available'`), `$errors = []` | Renderiza `views/services/create.php` |
| `POST` | `action=store` | `POST`: `name`, `category`, `price`, `duration_minutes`, `specialist`, `description`, `status` | Verifica método `POST`; valida en `validateService()` incluyendo unicidad `Service::nameExists()`; inserta en `services` | **Válido**: PRG `index&success=created`<br>**Inválido**: Re-renderiza `views/services/create.php` con `$errors` y datos preservados |
| `GET` | `action=show&id={id}` | `GET`: `id` (entero > 0) | Verifica existencia de servicio; carga contrataciones ordenadas por `service_date DESC, id DESC` | **Existe**: Renderiza `views/services/show.php`<br>**No existe**: `index&error=not_found` |
| `GET` | `action=edit&id={id}` | `GET`: `id` (entero > 0) | Verifica existencia de servicio | **Existe**: Renderiza `views/services/edit.php`<br>**No existe**: `index&error=not_found` |
| `POST` | `action=update` | `POST`: `id`, `name`, `category`, `price`, `duration_minutes`, `specialist`, `description`, `status` | Verifica método `POST` y existencia de servicio; valida con `validateService($input, $id)` excluyendo `$id` en unicidad | **Válido**: Actualiza y PRG `index&success=updated`<br>**Inválido**: Re-renderiza `views/services/edit.php` con `$errors` y datos combinados preservando `id`<br>**No existe**: `index&error=not_found` |
| `GET` | `action=delete&id={id}` | `GET`: `id` (entero > 0) | Verifica existencia; si `Service::hasRequests($id)` es `true` bloquea borrado; si `false`, ejecuta `Service::delete($id)` | **Éxito**: PRG `index&success=deleted`<br>**Con historial**: `index&error=service_has_requests`<br>**No existe**: `index&error=not_found`<br>**Fallo**: `index&error=delete_failed` |

### 2.2. Contrataciones de Servicios por Miembros

| Método | URL (`/index.php?controller=service&...`) | Entrada (GET / POST) | Comportamiento del SERVIDOR | Respuesta al CLIENTE |
|--------|-------------------------------------------|----------------------|-----------------------------|----------------------|
| `GET` | `action=createRequest&service_id={service_id}` | `GET`: `service_id` (entero > 0) | Verifica existencia del servicio y que `status === 'available'`; carga `$members`; pre-sugiere `agreed_amount = $service['price']`, `service_date = date('Y-m-d')`, `status = 'pending'` | **Disponible**: Renderiza `views/services/request_create.php`<br>**No disponible**: PRG `show&id={service_id}&error=service_unavailable`<br>**No existe**: `index&error=not_found` |
| `POST` | `action=storeRequest` | `POST`: `service_id`, `member_id`, `service_date`, `agreed_amount`, `status`, `notes` | Verifica método `POST`, existencia de servicio y `status === 'available'`; valida en `validateRequest()` | **Válido**: Inserta en `service_requests` y PRG `show&id={service_id}&success=created`<br>**Inválido**: Re-renderiza `views/services/request_create.php` con `$errors` y datos preservados<br>**No disponible**: `show&id={service_id}&error=service_unavailable`<br>**No existe**: `index&error=not_found` |
| `GET` | `action=editRequest&id={id}` | `GET`: `id` (entero > 0) | Verifica existencia de contratación y servicio padre; carga `$members` | **Existe**: Renderiza `views/services/request_edit.php`<br>**No existe**: `index&error=not_found` |
| `POST` | `action=updateRequest` | `POST`: `id`, `service_id`, `member_id`, `service_date`, `agreed_amount`, `status`, `notes` | Verifica método `POST` y existencia de contratación (resuelve `service_id` autoritativo desde BD); valida con `validateRequest()` | **Válido**: Actualiza y PRG `show&id={service_id}&success=updated`<br>**Inválido**: Re-renderiza `views/services/request_edit.php` con `$errors` y datos combinados preservando `id` y `service_id`<br>**No existe**: `index&error=not_found` |
| `GET` | `action=deleteRequest&id={id}` | `GET`: `id` (entero > 0) | Verifica existencia; obtiene `service_id` antes de eliminar; ejecuta `ServiceRequest::delete($id)` | **Éxito**: PRG `show&id={service_id}&success=deleted`<br>**No existe**: `index&error=not_found`<br>**Fallo**: `show&id={service_id}&error=delete_failed` |

---

## 3. Contrato de Seguridad y Presentación (CLIENTE / SERVIDOR)

1. **Verificación de Método HTTP (`POST`)**: Las acciones mutadoras por formulario (`store`, `update`, `storeRequest`, `updateRequest`) MUST verificar `$_SERVER['REQUEST_METHOD'] === 'POST'`, redirigiendo limpiamente a `/index.php?controller=service&action=index` si llegan por `GET`.
2. **Sanitización XSS**: Toda variable PHP renderizada en `views/services/*.php` MUST pasar por `htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8')`.
3. **Confirmación de Eliminación**: Los enlaces de borrado de servicio (`views/services/index.php` y `views/services/show.php`) y de contratación (`views/services/show.php`) MUST incluir `onclick="return confirm('...')"` en el cliente.
4. **Consultas Seguras**: Ningún método de `Service.php` o `ServiceRequest.php` usará `->query()` ni interpolación SQL; todas las consultas usarán `prepare()` + `execute()`.
5. **Estilos Responsivos**: Se reutilizarán las clases existentes (`.actions`, `.filter-form`, `.filter-grid`, `.filter-actions`, `.routine-summary`, `.detail-grid`, `.detail-item`, `.actions-inline`, `.table`, `.form`, `.badge`, `.empty-state`) añadiendo únicamente `.badge-danger` y `.badge-secondary` en `public/assets/css/style.css` para estados de servicios/contrataciones.
