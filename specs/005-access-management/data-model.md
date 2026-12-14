# Modelo de Datos: Gestión de Accesos (Inicio de Sesión, Usuarios y Roles)

**Feature**: `005-access-management` | **Fecha**: 2026-12-14 | **Base**: [spec.md](spec.md), [research.md](research.md)

---

## 1. Diagrama Entidad-Relación (PostgreSQL)

```text
+-----------------------------------+          +------------------------------------+
|               roles               |          |               users                |
+-----------------------------------+          +------------------------------------+
| PK id                             |<--1..N---| PK id                              |
|    name (VARCHAR 50, UNIQUE)      | ON DEL   | FK role_id (NOT NULL)              |
|    description (TEXT, NULL)       | RESTRICT |    name (VARCHAR 100)              |
|    permissions (TEXT)             |          |    email (VARCHAR 100, UNIQUE)     |
|    status ('active'|'inactive')   |          |    password_hash (VARCHAR 255)     |
|    created_at (TIMESTAMP)         |          |    status ('active'|'inactive')    |
+-----------------------------------+          |    last_login_at (TIMESTAMP, NULL) |
                                               |    created_at (TIMESTAMP)          |
                                               +------------------------------------+
```

---

## 2. Definición de Entidades y Tablas

### 2.1. `roles` (Nueva tabla en `database/schema.sql`)

Define los perfiles de acceso y el listado de módulos autorizados por perfil.

| Columna | Tipo PostgreSQL | Restricciones | Default | Descripción |
|---------|-----------------|---------------|---------|-------------|
| `id` | `SERIAL` | `PRIMARY KEY` | Autoincremental | Identificador único del rol |
| `name` | `VARCHAR(50)` | `NOT NULL`, índice único `LOWER(name)` | — | Nombre único del rol (ej. `Administrador`, `Entrenador`, `Recepcionista`) |
| `description` | `TEXT` | `NULL` | `NULL` | Descripción del alcance del rol (opcional) |
| `permissions` | `TEXT` | `NOT NULL` | `''` | Lista CSV normalizada de claves de módulos permitidos (`Role::AVAILABLE_MODULES`) |
| `status` | `VARCHAR(20)` | `NOT NULL`, `CHECK (status IN ('active', 'inactive'))` | `'active'` | Estado operativo (`active` = Activo, `inactive` = Inactivo) |
| `created_at` | `TIMESTAMP` | `NOT NULL` | `CURRENT_TIMESTAMP` | Fecha y hora de creación |

**Índices**:
- `idx_roles_name_lower` (`UNIQUE` sobre `LOWER(name)`) para evitar nombres duplicados con distinta capitalización.

**Nota de consulta PostgreSQL (`user_count`)**:
- Al listar roles en `models/Role.php`, se MUST unir la subconsulta agregada `(SELECT role_id, COUNT(*) AS user_count FROM users GROUP BY role_id)` para cumplir con `GROUP BY` estricto en PostgreSQL (`SQLSTATE[42803]`).

---

### 2.2. `users` (Nueva tabla en `database/schema.sql`)

Representa una cuenta de usuario del personal del gimnasio.

| Columna | Tipo PostgreSQL | Restricciones | Default | Descripción |
|---------|-----------------|---------------|---------|-------------|
| `id` | `SERIAL` | `PRIMARY KEY` | Autoincremental | Identificador único del usuario |
| `role_id` | `INTEGER` | `NOT NULL`, `REFERENCES roles(id) ON DELETE RESTRICT` | — | Rol asignado (impide eliminar roles en uso) |
| `name` | `VARCHAR(100)` | `NOT NULL` | — | Nombre completo del usuario |
| `email` | `VARCHAR(100)` | `NOT NULL`, índice único `LOWER(email)` | — | Correo electrónico único para autenticación |
| `password_hash` | `VARCHAR(255)` | `NOT NULL` | — | Hash bcrypt irreversible (`password_hash`) |
| `status` | `VARCHAR(20)` | `NOT NULL`, `CHECK (status IN ('active', 'inactive'))` | `'active'` | Estado de la cuenta (`active` = Activo, `inactive` = Inactivo) |
| `last_login_at` | `TIMESTAMP` | `NULL` | `NULL` | Marca temporal del último inicio de sesión exitoso |
| `created_at` | `TIMESTAMP` | `NOT NULL` | `CURRENT_TIMESTAMP` | Fecha y hora de registro |

**Índices**:
- `idx_users_email_lower` (`UNIQUE` sobre `LOWER(email)`).
- `idx_users_role_status` sobre `users (role_id, status)` para acelerar filtros combinados.

---

## 3. Reglas de Validación y Protección (SERVIDOR)

Todas las entradas de texto (excepto contraseñas, que se validan sin alterar caracteres internos salvo validación de vacío) se procesan con `trim()` y el helper `stringLength()` (`mb_strlen` con respaldo `strlen`).

### 3.1. Autenticación (`AuthController::authenticate`)

| Regla | Comportamiento |
|-------|----------------|
| `email` o `password` vacíos | Error por campo (`'El correo electrónico es requerido'`, `'La contraseña es requerida'`) |
| Usuario inexistente o `password_verify` falso | Error general `'Credenciales incorrectas'`; conserva `email`, nunca contraseña |
| Usuario `inactive` o Rol `inactive` (con contraseña válida) | Error `'Su cuenta o rol se encuentra inactivo. Contacte al administrador.'` |
| Éxito | `session_regenerate_id(true)`, guarda `$_SESSION['user_id']`, ejecuta `User::updateLastLogin($id)` y redirige al primer módulo autorizado |

### 3.2. Validación de Usuario (`UserController::validateUser`)

| Campo | Regla | Mensaje de error (español) |
|-------|-------|----------------------------|
| `name` | Obligatorio, no solo espacios, `1..100` chars | `'El nombre completo es requerido'` / `'El nombre no puede superar 100 caracteres'` |
| `email` | Obligatorio, `FILTER_VALIDATE_EMAIL`, `<= 100` chars, único (`User::emailExists($email, $excludeId)`) | `'El correo electrónico es requerido'` / `'El correo electrónico no es válido'` / `'El correo no puede superar 100 caracteres'` / `'El correo ya está registrado'` |
| `password` | Obligatoria al crear; opcional al editar (si ambos vacíos conserva hash). Si se indica, `8..72` chars | `'La contraseña es requerida'` / `'La contraseña debe tener entre 8 y 72 caracteres'` |
| `password_confirm` | Debe coincidir con `password` cuando se define contraseña | `'La confirmación de contraseña no coincide'` |
| `role_id` | Entero > 0 existente y activo en `roles` (en edición permite conservar rol actual si no cambia) | `'Debe seleccionar un rol válido y activo'` |
| `status` | `'active'` o `'inactive'`; bloquea auto-desactivación y desactivación/cambio de rol del último Administrador activo | `'El estado seleccionado no es válido'` / `'No puede desactivar su propia cuenta en sesión'` / `'Debe existir al menos un Administrador activo en el sistema'` |

### 3.3. Validación de Rol (`RoleController::validateRole`)

| Campo | Regla | Mensaje de error (español) |
|-------|-------|----------------------------|
| `name` | Obligatorio, `1..50` chars, único (`Role::nameExists($name, $excludeId)`). En edición del rol `Administrador`, mantiene nombre protegido | `'El nombre del rol es requerido'` / `'El nombre del rol no puede superar 50 caracteres'` / `'Ya existe un rol con ese nombre'` |
| `description` | Opcional (`''` -> `null`) | — |
| `permissions` | Al menos 1 clave válida de `Role::AVAILABLE_MODULES` (`member`, `class`, `payment`, `routine`, `service`, `user`, `role`) | `'Debe seleccionar al menos un módulo permitido'` |
| `status` | `'active'` o `'inactive'`; bloquea desactivar el rol `Administrador` | `'El estado seleccionado no es válido'` / `'El rol Administrador no puede desactivarse'` |

---

## 4. Estrategia de Datos Iniciales Idempotentes (`FR-016`)

En `database/schema.sql`, se sembrarán idempotente mediante `INSERT ... SELECT ... WHERE NOT EXISTS`:

1. **Roles semilla (3)**:
   - `Administrador`: `'Acceso total a todos los módulos del sistema.'`, permisos `'member,class,payment,routine,service,user,role'`, `'active'`.
   - `Entrenador`: `'Gestión de miembros, clases, rutinas y servicios.'`, permisos `'member,class,routine,service'`, `'active'`.
   - `Recepcionista`: `'Gestión de miembros, clases, pagos y servicios.'`, permisos `'member,class,payment,service'`, `'active'`.

2. **Usuarios semilla (3, con hashes bcrypt verificados)**:
   - `Administrador Principal` (`admin@gimnasio.com`, rol `Administrador`, clave demo `Admin123!`, hash `$2y$10$DwJPVnwPb0jlcLYVbFCa1.T3mWyaNJLxuG93tk52W2I5AG5ng8Mti`).
   - `Entrenador Demo` (`entrenador@gimnasio.com`, rol `Entrenador`, clave demo `Entrenador123!`, hash `$2y$10$7f0VzwC5jF7CBRchKkAXbObluYSsX.ade./i4bd4wwixRL5EmTyYq`).
   - `Recepcionista Demo` (`recepcion@gimnasio.com`, rol `Recepcionista`, clave demo `Recepcion123!`, hash `$2y$10$OlFGlN9KHhyBlaU4fLLNIe2BnALMfHvjhY3PEUik6t1elmyW5h6e.`).
