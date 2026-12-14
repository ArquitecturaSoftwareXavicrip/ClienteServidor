# CS-004 – Servidor sin estado con tokens, replicable

**Estado:** Aceptado (reemplaza a CS-003) · **Catálogo:** ADR-08 · ADR-11

## Decisión
- El SERVIDOR no guarda sesiones. Al iniciar sesión entrega un **token firmado (HMAC-SHA256)** en la cookie
  `auth` (HttpOnly, SameSite=Strict, 8 horas) con el usuario, la versión del token y la expiración.
- El CSRF es un token *double-submit* firmado (cookie `csrf` = campo oculto `csrf`).
- La clave de firma viene de `APP_KEY`; si no existe se genera una vez y se guarda en la base (tabla
  `app_keys`), compartida por todas las réplicas.
- Cerrar sesión o cambiar la contraseña sube `users.token_version`, lo que invalida los tokens anteriores.
  Desactivar un usuario o cambiar su rol tiene efecto en la siguiente petición.
- Autorización por rol en el SERVIDOR antes de ejecutar el controlador (`config/Permissions.php`).
- **Escalado:** el SERVIDOR corre en varias réplicas iguales; el nodo CLIENTE reparte con un `upstream`
  de Nginx, deja fuera una réplica que falla (`max_fails`) y reintenta en otra (`proxy_next_upstream`).
  Cada réplica tiene chequeo de salud (`/health.php`).

## Cumplimiento en el código
- No existe `session_start()` ni `$_SESSION` en el proyecto.
- `config/Token.php`, `controllers/SecureController.php`, `controllers/AuthController.php::currentUser()`.
- `docker/docker-compose.yml`: sin IP fija para `servidor`; `--scale servidor=2`.
- `docker/dos-equipos/servidor/docker-compose.yml`: `servidor` y `servidor-replica` (puertos 8000 y 8001).
- Cabecera `X-Servidor` y pie de página: muestran qué réplica respondió.
