# Contrato de Rutas HTTP e Interfaz Cliente-Servidor: Gestión de Accesos

**Feature**: `005-access-management` | **Fecha**: 2026-12-14 | **Base**: [spec.md](spec.md), [data-model.md](data-model.md)

Todas las peticiones HTTP del **CLIENTE** ingresan por `public/index.php` mediante `?controller=<clave>&action=<accion>`. Antes de despachar cualquier controlador protegido (`controller !== 'auth'`), el **SERVIDOR** ejecuta `Auth::requireAccess($controllerName, $controllers)`.

---

## 1. Integración en Router, Layout y Guardia Central (`public/index.php` y `header.php`)

1. **Mapa `$controllers` en `public/index.php`**:
   - Agrega `'auth' => 'AuthController'`, `'user' => 'UserController'`, `'role' => 'RoleController'`.
   - Guardia en router: tras validar que `$controllers[$controllerName]` existe, ejecuta `Auth::requireAccess($controllerName, $controllers)` cuando `$controllerName !== 'auth'`.
2. **Menú y barra de usuario en `views/layouts/header.php`**:
   - Si existe `$currentUser` autenticado:
     - Muestra nombre completo, nombre del rol y enlace `<a href="/index.php?controller=auth&action=logout" ...>Cerrar sesión</a>`.
     - Renderiza en `<nav class="nav">` solo los módulos cuya clave exista en `$controllers` **y** donde `Auth::canAccess($currentUser, $key)` retorne `true`:
       `member` ("Miembros"), `class` ("Clases"), `payment` ("Pagos"), `routine` ("Rutinas"), `service` ("Servicios" si está registrado en `$controllers`), `user` ("Usuarios"), `role` ("Roles").
3. **Mensajes globales en `views/layouts/header.php`**:
   - En `$_GET['success']`: `'logged_out' => 'Sesión cerrada exitosamente'`
   - En `$_GET['error']`:
     - `'auth_required' => 'Debe iniciar sesión para acceder al sistema'`
     - `'session_inactive' => 'Su sesión fue cerrada porque su cuenta o rol se encuentra inactivo'`
     - `'forbidden' => 'No tiene permisos para acceder al módulo solicitado'`
     - `'cannot_delete_self' => 'No puede eliminar su propia cuenta mientras tiene la sesión activa'`
     - `'last_admin_protected' => 'Debe existir al menos un Administrador activo en el sistema'`
     - `'admin_role_protected' => 'El rol Administrador del sistema no puede ser eliminado ni desactivado'`
     - `'role_has_users' => 'No se puede eliminar un rol que tiene usuarios asignados'`

---

## 2. Endpoints HTTP de Autenticación (`AuthController`)

| Método | URL (`/index.php?controller=auth&...`) | Entrada | Comportamiento del SERVIDOR | Respuesta al CLIENTE |
|--------|----------------------------------------|---------|-----------------------------|----------------------|
| `GET` | `action=login` | — | Si ya hay usuario autenticado activo, redirige a su primer módulo autorizado; si no, renderiza formulario de acceso | Renderiza `views/auth/login.php` |
| `POST` | `action=authenticate` | `POST`: `email`, `password` | Verifica `POST`; valida correo y contraseña contra `User::getByEmail()` + `password_verify()` y estado activo de usuario y rol. En éxito: `Auth::login()`, `updateLastLogin()` | **Válido**: PRG `/index.php?controller=<primer_modulo>&action=index`<br>**Inválido / inactivo**: Re-renderiza `views/auth/login.php` conservando `email` (nunca contraseña) |
| `GET`/`POST` | `action=logout` | — | Destruye la sesión PHP (`Auth::logout()`) | PRG `/index.php?controller=auth&action=login&success=logged_out` |

---

## 3. Endpoints HTTP de Usuarios (`UserController` — Requiere permiso `'user'`)

| Método | URL (`/index.php?controller=user&...`) | Entrada | Comportamiento del SERVIDOR | Respuesta al CLIENTE |
|--------|----------------------------------------|---------|-----------------------------|----------------------|
| `GET` | `action=index` (filtros opcionales) | `GET`: `role_id`, `status`, `search` | Normaliza filtros; consulta `User::getAll($filters)` y `Role::getAll()` | Renderiza `views/users/index.php` |
| `GET` | `action=create` | — | Carga roles activos (`Role::getActive()`); defaults (`status = 'active'`) | Renderiza `views/users/create.php` |
| `POST` | `action=store` | `POST`: `name`, `email`, `password`, `password_confirm`, `role_id`, `status` | Verifica `POST`; valida en `validateUser($input, null)`; genera hash con `password_hash(..., PASSWORD_DEFAULT)`; inserta | **Válido**: PRG `index&success=created`<br>**Inválido**: Re-renderiza `views/users/create.php` conservando datos (sin contraseñas) |
| `GET` | `action=edit&id={id}` | `GET`: `id` (entero > 0) | Verifica existencia de usuario; carga roles (`Role::getAll()`) | **Existe**: `views/users/edit.php`<br>**No existe**: `index&error=not_found` |
| `POST` | `action=update` | `POST`: `id`, `name`, `email`, `password`, `password_confirm`, `role_id`, `status` | Verifica `POST` y existencia; valida (contraseña opcional si ambos vacíos; protege auto-desactivación y último `Administrador` activo) | **Válido**: Actualiza (cambia `password_hash` solo si se ingresó nueva) y PRG `index&success=updated`<br>**Inválido**: Re-renderiza `views/users/edit.php` preservando entradas (sin contraseñas) |
| `GET` | `action=delete&id={id}` | `GET`: `id` (entero > 0) | Verifica existencia; bloquea si `$id === $currentUserId` (`cannot_delete_self`) o si es el último `Administrador` activo (`last_admin_protected`); si válido, elimina | **Éxito**: PRG `index&success=deleted`<br>**Auto-borrado**: `index&error=cannot_delete_self`<br>**Último admin**: `index&error=last_admin_protected`<br>**No existe**: `index&error=not_found`<br>**Fallo**: `index&error=delete_failed` |

---

## 4. Endpoints HTTP de Roles (`RoleController` — Requiere permiso `'role'`)

| Método | URL (`/index.php?controller=role&...`) | Entrada | Comportamiento del SERVIDOR | Respuesta al CLIENTE |
|--------|----------------------------------------|---------|-----------------------------|----------------------|
| `GET` | `action=index` | — | Consulta `Role::getAll()` con conteo `user_count` | Renderiza `views/roles/index.php` |
| `GET` | `action=create` | — | Inicializa `$role` con defaults (`status = 'active'`, `permissions = []`) | Renderiza `views/roles/create.php` |
| `POST` | `action=store` | `POST`: `name`, `description`, `permissions[]`, `status` | Verifica `POST`; valida nombre único, al menos 1 módulo válido y estado; inserta | **Válido**: PRG `index&success=created`<br>**Inválido**: Re-renderiza `views/roles/create.php` con datos preservados |
| `GET` | `action=edit&id={id}` | `GET`: `id` (entero > 0) | Verifica existencia de rol | **Existe**: `views/roles/edit.php`<br>**No existe**: `index&error=not_found` |
| `POST` | `action=update` | `POST`: `id`, `name`, `description`, `permissions[]`, `status` | Verifica `POST` y existencia; protege nombre/estado/permiso `'role'` del rol `Administrador`; valida unicidad excluyendo `$id` | **Válido**: Actualiza y PRG `index&success=updated`<br>**Inválido**: Re-renderiza `views/roles/edit.php` preservando entradas |
| `GET` | `action=delete&id={id}` | `GET`: `id` (entero > 0) | Verifica existencia; bloquea si es rol `Administrador` (`admin_role_protected`) o si `Role::hasUsers($id)` (`role_has_users`); si válido, elimina | **Éxito**: PRG `index&success=deleted`<br>**Admin**: `index&error=admin_role_protected`<br>**En uso**: `index&error=role_has_users`<br>**No existe**: `index&error=not_found`<br>**Fallo**: `index&error=delete_failed` |

---

## 5. Contrato de Seguridad y Presentación (CLIENTE / SERVIDOR)

1. **Verificación de Método HTTP (`POST`)**: `authenticate`, `store` y `update` en usuarios y roles MUST verificar `$_SERVER['REQUEST_METHOD'] === 'POST'`.
2. **Sanitización XSS**: Toda variable PHP renderizada en `views/auth/*.php`, `views/users/*.php`, `views/roles/*.php` y `views/layouts/header.php` MUST pasar por `htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8')`.
3. **Consultas Seguras**: Cero `->query()` en `Auth.php`, `Role.php`, `User.php`, `AuthController.php`, `UserController.php` y `RoleController.php`.
4. **Cero Credenciales Hardcodeadas en `config/`**: `config/Auth.php` no debe contener literales ni asignaciones que coincidan con `password.*=.*['"]`.
5. **Confirmación de Eliminación**: Los enlaces `"Eliminar"` en `views/users/index.php` y `views/roles/index.php` MUST incluir `onclick="return confirm('...')"`.
