# Guía de Validación Rápida (Quickstart): Gestión de Accesos

**Feature**: `005-access-management` | **Fecha**: 2026-12-14 | **Referencias**: [data-model.md](data-model.md), [contracts/http-routes.md](contracts/http-routes.md)

Esta guía permite verificar de extremo a extremo el **Módulo Gestiona Accesos (Login, Usuarios y Roles)** sobre la rama `005-access-management` y el despliegue Docker en 2 nodos.

---

## 1. Preparación de Base de Datos e Idempotencia

Con el entorno Docker en ejecución (`docker compose up -d --build`), aplica `database/schema.sql` dos veces consecutivas sobre `gimnasio-db`:

```bash
docker compose exec -T db psql -U postgres -d gimnasio_db -f /docker-entrypoint-initdb.d/01-schema.sql
docker compose exec -T db psql -U postgres -d gimnasio_db -f /docker-entrypoint-initdb.d/01-schema.sql
docker compose exec -T db psql -U postgres -d gimnasio_db -c "SELECT (SELECT COUNT(*) FROM roles) AS roles_count, (SELECT COUNT(*) FROM users) AS users_count;"
```

**Resultado esperado**: `roles_count = 3`, `users_count = 3` sin errores en ambas ejecuciones.

### Credenciales Semilla de Demostración

| Rol | Correo | Contraseña | Módulos Autorizados |
|-----|--------|------------|---------------------|
| **Administrador** | `admin@gimnasio.com` | `Admin123!` | Todos (`member`, `class`, `payment`, `routine`, `service`, `user`, `role`) |
| **Entrenador** | `entrenador@gimnasio.com` | `Entrenador123!` | `member`, `class`, `routine` *(y `service` tras merge)* |
| **Recepcionista** | `recepcion@gimnasio.com` | `Recepcion123!` | `member`, `class`, `payment` *(y `service` tras merge)* |

---

## 2. Escenarios de Validación End-to-End (`http://localhost:8082`)

### Escenario A — Protección de Acceso, Login y Logout (US1)
1. Sin haber iniciado sesión (ventana privada o limpiando cookies), abre `http://localhost:8082/index.php?controller=member&action=index`.
2. **Esperado (`SC-001`)**: Redirige a `controller=auth&action=login&error=auth_required`.
3. Intenta iniciar sesión con contraseña incorrecta -> muestra error conservando el correo y con campos de contraseña vacíos.
4. Inicia sesión con `admin@gimnasio.com` / `Admin123!` -> accede a Miembros viendo `"Administrador Principal (Administrador)"` y el botón `"Cerrar sesión"`.
5. Pulsa `"Cerrar sesión"` -> redirige a login con aviso de cierre exitoso; volver a `controller=member&action=index` vuelve a redirigir a login.

### Escenario B — Control de Acceso por Roles (US2)
1. Inicia sesión con `entrenador@gimnasio.com` / `Entrenador123!`.
2. Verifica que el menú muestra **Miembros**, **Clases** y **Rutinas**, ocultando **Pagos**, **Usuarios** y **Roles**.
3. Intenta navegar manualmente a `http://localhost:8082/index.php?controller=payment&action=index` y `controller=user&action=index`.
4. **Esperado (`SC-002`)**: El servidor bloquea ambas rutas y redirige con alerta `"No tiene permisos para acceder al módulo solicitado"`.

### Escenario C — Gestión de Usuarios y Protecciones (US3)
1. Inicia sesión como `Administrador` y entra a **Usuarios**.
2. Crea un nuevo usuario `Entrenador` con contraseña válida (>= 8 chars), cierra sesión e inicia sesión con el nuevo usuario para validar `password_hash`/`password_verify`.
3. Vuelve como `Administrador`, edita ese usuario dejando la contraseña en blanco y cambiando su nombre -> verifica que aún puede iniciar sesión con su contraseña original.
4. Intenta eliminar o desactivar tu propia cuenta en sesión (`admin@gimnasio.com`) -> bloqueado (`cannot_delete_self` / error de estado).
5. Si solo hay 1 `Administrador` activo, intenta cambiar su rol -> bloqueado (`last_admin_protected`).

### Escenario D — Gestión de Roles, Filtros y Revocación en Vivo (US4 y Edge Cases)
1. En **Roles**, intenta eliminar o desactivar el rol `Administrador` o eliminar `Entrenador` (que tiene usuarios) -> bloqueado (`admin_role_protected` / `role_has_users`).
2. Crea un rol `"Auditoría"` con acceso únicamente a `Clases`, asigna un usuario a ese rol e inicia sesión -> verifica que solo ve y accede a `Clases`.
3. Con dos navegadores/sesiones (Admin + Auditoría), edita el rol `"Auditoría"` agregando `Rutinas` o desactivando el usuario -> recarga la sesión del usuario y confirma aplicación inmediata (`SC-006`).
4. En **Usuarios**, filtra por rol, estado y búsqueda de texto, y limpia filtros.

---

## 3. Puertas de Calidad y DevSecOps

```bash
# Sintaxis PHP dentro del contenedor servidor
docker compose exec -T servidor sh -c 'find /var/www/html -name "*.php" -not -path "*/vendor/*" -exec php -l {} \;'

# Reglas de seguridad de ci-cd.yml y security.yml
grep -rn -e "->query(" --include="*.php" config/Auth.php models/Role.php models/User.php controllers/AuthController.php controllers/UserController.php controllers/RoleController.php
grep -rn -e "echo.*\$" --include="*.php" views/auth/ views/users/ views/roles/ | grep -v "htmlspecialchars"
grep -rn -E -e "eval\(|exec\(|system\(|shell_exec\(|passthru\(" --include="*.php" config/Auth.php models/Role.php models/User.php controllers/AuthController.php controllers/UserController.php controllers/RoleController.php views/auth/ views/users/ views/roles/
grep -rn -E -e "password.*=.*['\"].*['\"]" --include="*.php" config/ | grep -v "//\|#"
```

**Resultado esperado**: 0 errores de sintaxis y 0 hallazgos en los cuatro chequeos grep.
