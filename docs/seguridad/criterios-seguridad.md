# Criterios Obligatorios de Seguridad

> **Estado actualizado (Fase 3)**: Los controles de aplicación (variables de entorno `.env`/`Env`, escape `Security::e()`, CSRF con `hash_equals()`, mutaciones `POST`, sesiones endurecidas, autenticación `AuthController`/`UserController`, RBAC centralizado `Permissions` con roles `admin`/`employee`/`instructor`, validación estricta `Validator`, cabeceras HTTP y manejo global de `Throwable`) fueron **implementados en la rama `feature/fase-3-saneamiento`**. Su ejecución en vivo con PHP 8.1+, PostgreSQL 14+ y Nginx en dos nodos permanece pendiente de verificación en entorno con runtime instalado (ver `INFORME_SANEAMIENTO_FASE3.md`).

---

## 1. Protección de datos y configuración

### 1.1. Gestión de credenciales y secretos
- **Prohibido almacenar secretos o credenciales en Git**.
- `config/database.php` deberá leer la configuración desde **variables de entorno** (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `APP_ENV`) con un archivo plantilla `config/.env.example` (sin valores reales) y asegurar que `.env` esté excluido en `.gitignore`.
- En el Nodo 2, las credenciales se inyectarán vía entorno de PHP-FPM o archivo `.env` fuera de `public/` con permisos restrictivos (`640`).
- **El Nodo 1 nunca debe almacenar credenciales de PostgreSQL.**

### 1.2. Protección contra SQL Injection
- Toda operación contra PostgreSQL debe utilizar **PDO con Prepared Statements** (`prepare()` + `execute()`), manteniendo `PDO::ATTR_EMULATE_PREPARES => false`.
- Prohibido concatenar variables de usuario en cláusulas `WHERE`, `ORDER BY`, `LIMIT` o nombres de columnas; para ordenamientos o filtros dinámicos utilizar **listas blancas estrictas**.

### 1.3. Validación de entradas en el servidor
- Todo dato proveniente de `$_GET`, `$_POST` o cabeceras se considera no confiable, independientemente de validaciones HTML5 o JavaScript.
- Obligatorio validar en servidor:
  - Tipos estrictos (`filter_var(..., FILTER_VALIDATE_INT)` para IDs/cantidades, `FILTER_VALIDATE_EMAIL`, formatos de fecha/hora `DateTime::createFromFormat`).
  - Rangos numéricos y longitudes máximas consistentes con el esquema PostgreSQL (`VARCHAR(n)`).
  - Listas blancas para todos los campos enumerados (`status`, `role`, `payment_method`, `size`, `level`, `meal_type`, `movement_type`).
  - Existencia previa de claves foráneas y estado válido de entidades relacionadas.
  - Recálculo en servidor de valores críticos (`unit_price`, `total_amount`, `price_applied`, `access_status`).

### 1.4. Protección contra XSS (Escape de salidas)
- Toda salida dinámica en HTML y atributos debe escaparse mediante un helper centralizado (ej. `e($value)`):
  - `htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.
- Corregir de forma prioritaria el **XSS reflejado** en `public/index.php` (donde actualmente se imprime `$action` sin escapar) y asegurar el escape en atributos `href`, `value` y `data-*`.
- Prohibido insertar HTML no confiable mediante `innerHTML` en JavaScript.

---

## 2. Autenticación, sesiones y autorización (RBAC)

### 2.1. Autenticación y contraseñas
- Implementar tabla `users` y flujo `AuthController` (`loginForm`, `login`, `logout`).
- Almacenar contraseñas únicamente con `password_hash($password, PASSWORD_DEFAULT)` (bcrypt o Argon2id) y verificar con `password_verify()`.
- Aplicar mensajes genéricos ante error de login ("Credenciales inválidas") sin revelar si el correo existe.

### 2.2. Sesiones PHP seguras
Configurar antes de `session_start()`:
- `session.use_strict_mode = 1`
- `session.use_only_cookies = 1`
- Cookie de sesión con:
  - `httponly => true`
  - `samesite => 'Lax'`
  - `secure => true` cuando la conexión llegue por HTTPS (`X-Forwarded-Proto: https`).
- Regenerar el identificador de sesión (`session_regenerate_id(true)`) tras iniciar sesión y destruir sesión + cookie al cerrar sesión.
- Definir timeout de inactividad razonable en servidor.

### 2.3. Roles iniciales y matriz de permisos

Se proponen **3 roles iniciales** justificados por la operación real de un gimnasio:

1. **`admin` (Administrador)**: control completo del sistema, configuración de catálogos (servicios, casilleros, productos, tipos de membresía, usuarios e instructores), ajustes de inventario y auditoría.
2. **`employee` (Empleado / Recepción)**: operación diaria de atención al cliente (gestión de miembros, registro de pagos, contratación de servicios, asignación/liberación de casilleros, control de accesos y ventas de productos). No puede alterar precios de catálogo ni gestionar usuarios.
3. **`instructor` (Instructor / Entrenador)**: gestión técnica de entrenamiento y seguimiento (clases, rutinas de ejercicios y planes alimenticios semanales), con consulta de lectura sobre miembros, servicios, casilleros, accesos y productos.

| Módulo / Recurso | `admin` | `employee` | `instructor` |
| :--- | :---: | :---: | :---: |
| **Usuarios / Roles** | CRUD | — | — |
| **Miembros** (`members`) | CRUD | CRUD | Lectura |
| **Clases** (`classes`) | CRUD | Lectura | CRUD |
| **Pagos** (`payments`) | Lectura / Crear | Lectura / Crear | — |
| **Instructores** *(si ADR-003)* | CRUD | Lectura | Lectura |
| **Servicios — Catálogo** (`services`) | CRUD / Activar | Lectura | Lectura |
| **Servicios — Contratados** (`member_services`) | Lectura / Asignar / Estado | Lectura / Asignar / Estado | Lectura |
| **Casilleros — Catálogo** (`lockers`) | CRUD / Mantenimiento | Lectura / Mantenimiento | Lectura |
| **Casilleros — Asignaciones** (`locker_assignments`) | Asignar / Liberar / Historial | Asignar / Liberar / Historial | Lectura |
| **Rutinas de ejercicios** (`workout_routines`, `routine_exercises`) | CRUD / Finalizar | Lectura | CRUD / Finalizar |
| **Alimentación y dietas** (`diet_plans`, `diet_meals`) | CRUD / Finalizar | Lectura | CRUD / Finalizar |
| **Accesos** (`access_logs`) | Check-in / Check-out / Historial | Check-in / Check-out / Historial | Lectura |
| **Productos — Catálogo y stock** (`products`, `product_stock_movements`) | CRUD / Reposición / Ajuste | Lectura | Lectura |
| **Productos — Ventas** (`product_sales`) | Registrar venta / Historial | Registrar venta / Historial | — |

### 2.4. Autorización en el servidor
- Toda acción del controlador debe validar **en el servidor** que existe sesión activa y que el rol del usuario está autorizado.
- Si no está autenticado -> redirección a login (`HTTP 302` o `401`).
- Si está autenticado sin permiso -> respuesta controlada **`HTTP 403 Forbidden`**.
- Ocultar enlaces en las vistas según el rol mejora la UX, pero **nunca sustituye la verificación en el servidor**.

---

## 3. Protección CSRF y control de métodos HTTP

- Generar un token CSRF criptográficamente seguro por sesión (`bin2hex(random_bytes(32))`) almacenado en `$_SESSION['csrf_token']`.
- Incluir `<input type="hidden" name="csrf_token" value="...">` en **todos los formularios `POST`**.
- Validar el token en servidor usando `hash_equals()` antes de ejecutar cualquier operación de escritura (`store`, `update`, `delete`, `toggleStatus`, `assignStore`, `release`, `checkIn`, `checkOut`, `saleStore`, etc.).
- **Prohibido ejecutar eliminaciones o cambios de estado mediante `GET`**: migrar las eliminaciones actuales de `MemberController::delete()` y `ClassController::delete()` a formularios `POST` con CSRF.
- Verificar `$_SERVER['REQUEST_METHOD'] === 'POST'` en toda acción mutadora; responder **`HTTP 405 Method Not Allowed`** si se invoca por otro método.
- Aplicar **Post/Redirect/Get (PRG)** tras mutaciones exitosas para evitar reenvío duplicado de formularios.

---

## 4. Manejo seguro de errores y enrutamiento

- Reemplazar las llamadas `die(...)` con mensajes técnicos por un manejador centralizado que capture `Throwable`.
- **Nunca exponer** mensajes de `PDOException`, sentencias SQL, rutas de servidor ni stack traces al navegador en modo producción (`display_errors = Off`, `log_errors = On`).
- Registrar los detalles técnicos en logs del servidor (`error_log`) con contexto mínimo sin contraseñas ni tokens.
- Responder códigos HTTP semánticamente correctos:
  - `400 Bad Request`: parámetros malformados.
  - `401 Unauthorized` / `302` a login: usuario no autenticado.
  - `403 Forbidden`: sin permisos o token CSRF inválido.
  - `404 Not Found`: controlador, acción o registro inexistente.
  - `405 Method Not Allowed`: método HTTP no permitido para la acción.
  - `500 Internal Server Error`: error inesperado con página de error genérica.
- Proteger el Front Controller con **lista blanca explícita de controladores y acciones públicas por controlador** (nunca despachar libremente con `method_exists()`).

---

## 5. Seguridad de infraestructura (Dos Nodos)

1. **Aislamiento de PostgreSQL en Nodo 2**:
   - `listen_addresses = 'localhost'` en `postgresql.conf`.
   - `pg_hba.conf` restringido exclusivamente a `127.0.0.1/32` y `::1/128`.
   - Usuario de aplicación dedicado con privilegios mínimos sobre `gimnasio_db` (evitar usar superusuario `postgres` en producción).
2. **Firewall y segmentación**:
   - Nodo 1: permite entrada `80`/`443` y salida hacia el puerto HTTP del Nodo 2.
   - Nodo 2: permite entrada HTTP **solo desde la IP del Nodo 1** y bloquea el puerto `5432` desde cualquier interfaz externa.
3. **Encabezados HTTP de seguridad** (configurados en Nginx Nodo 1 y/o PHP):
   - `X-Content-Type-Options: nosniff`
   - `X-Frame-Options: SAMEORIGIN`
   - `Referrer-Policy: strict-origin-when-cross-origin`
   - `Content-Security-Policy: default-src 'self'; style-src 'self'; script-src 'self'; form-action 'self'; frame-ancestors 'self'` *(ajustable si existen atributos inline temporales hasta eliminarlos)*.
   - `Strict-Transport-Security` (cuando se habilite HTTPS).
4. **HTTPS**: obligatorio habilitar TLS/HTTPS en el Nodo 1 (Nginx) cuando el entorno de despliegue disponga de dominio o certificado (Let's Encrypt o certificado interno de laboratorio).
5. **Protección de directorios en Nodo 2**: `DocumentRoot` estrictamente en `public/`, con denegación explícita en Nginx para `/.`, `config/`, `models/`, `controllers/`, `views/` y `database/`.

---

## 6. Referencias relacionadas

- [Arquitectura Actual](../arquitectura/arquitectura-actual.md)
- [Comunicación entre Dos Nodos](../arquitectura/comunicacion-dos-nodos.md)
- [Criterios DevSecOps](./criterios-devsecops.md)
- [Reglas Obligatorias de Desarrollo](../desarrollo/reglas-obligatorias.md)
