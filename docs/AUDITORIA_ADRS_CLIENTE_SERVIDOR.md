# Auditoría de cumplimiento de ADRs – Estilo Cliente-Servidor

**Proyecto:** Sistema de Gestión de Gimnasio (PHP MVC + PostgreSQL), carpeta `ClienteServidor/`
**Fecha:** 14-12-2026
**Alcance:** código, esquema de base de datos y despliegue (Docker y scripts `deploy-*.sh`). Solo lectura: no se modificó código.
**Criterio:** estricto. Un ADR "cumple" solo si toda la solución (código y despliegue) respeta la decisión. Si una parte sí y otra no, es "parcial".

> **Supuesto importante.** En la carpeta del proyecto no existen los documentos de ADR (no hay `docs/adr`, ni archivos que mencionen `CS-00x` o `ADR-xx`). Se usó como referencia la tabla "Decisiones típicas del estilo" entregada por el docente. Cuando la tabla no dice qué opción se eligió, se tomó la opción que el propio proyecto declara (cliente delgado, HTML desde el servidor) o la que la tabla implica (CS-003 fue **reemplazado** por CS-004, por lo que la decisión vigente es *servidor sin estado con tokens*). Si los ADR reales dicen otra cosa, hay que revisar esos veredictos.

---

## 1. Resumen

| Decisión | ADR catálogo | ADR batería | Veredicto |
|---|---|---|---|
| Reparto de responsabilidades (cliente delgado) | ADR-01 | CS-001 | 🟡 Parcial |
| Contrato y protocolo | ADR-02 · ADR-04 | CS-002 | 🟡 Parcial |
| Correlación de peticiones | ADR-09 | (en CS-002) | 🔴 No cumple |
| Estado de la sesión | ADR-08 · ADR-11 | CS-003 (reemplazado), CS-004 | 🔴 No cumple |
| Escalado del servidor | ADR-11 | CS-004 | 🔴 No cumple |
| Validación e integridad (servidor autoridad) | ADR-03 | CS-005 | 🟡 Parcial |
| Inferencia de IA | ADR-12 · 14 · 15 | CS-006 | ⚪ No aplica / no implementado |
| Modo sin conexión y sincronización | ADR-03 · ADR-04 | No se desarrolla | ⚪ No aplica (coherente) |

**Resultado global:** la solución **no cumple estrictamente** con el estilo. Cumple bien la separación de nodos con Docker y la autoridad del servidor en los módulos nuevos, pero falla en sesión sin estado, escalado, correlación de peticiones y en los módulos heredados (Miembros, Clases, Pagos).

---

## 2. Detalle por ADR

### CS-001 / ADR-01 – Cliente delgado (SSR/MPA) · 🟡 Parcial

**Lo que cumple**
- Todo el HTML se genera en el SERVIDOR: `public/index.php` enruta a controladores y estos hacen `require` de las vistas (`views/**`).
- El JavaScript del cliente solo mejora la experiencia, no tiene lógica de negocio: `public/assets/js/main.js` (autocompletar monto, ocultar alertas, marcar campos vacíos). Lo dice el propio archivo: "La validación principal se hace en el SERVIDOR".
- En Docker, el nodo CLIENTE (`docker/cliente.conf`) solo sirve `/assets/` y reenvía el resto al SERVIDOR. Es un cliente delgado puro.

**Lo que no cumple**
- `deploy-cliente.sh` (líneas 76–260) genera **otro cliente distinto**: un `index.html` + `client.js` que pide HTML al servidor con `fetch` en modo CORS y lo inyecta con `innerHTML` (líneas 175–202). Es un híbrido tipo SPA que contradice la decisión de cliente delgado.
- Ese cliente usa `credentials: 'omit'` (línea 150): no envía la cookie de sesión, así que **todos los formularios de los módulos nuevos fallarían con 403** (token CSRF), y además solo conoce Miembros, Clases y Pagos.
- `DESPLIEGUE_DOS_NODOS.md` habla de "API Endpoints" y "API REST (opcional)" que no existen.

**Corrección**
- Declarar una sola vía de despliegue: el proxy inverso (Nginx en el nodo cliente → Apache en el nodo servidor), como en `docker/cliente.conf`.
- Retirar o marcar como obsoleto el cliente `fetch` de `deploy-cliente.sh` y alinear `DESPLIEGUE_DOS_NODOS.md`.

### CS-002 / ADR-02 · ADR-04 – Contrato y protocolo · 🟡 Parcial

**Lo que cumple**
- Protocolo único: HTTP con formularios HTML (GET para leer, POST para cambiar) en todos los módulos que heredan de `SecureController` (`requireValidPost()` exige POST + token CSRF).
- No se mezclan protocolos (no hay WebSocket, gRPC ni GraphQL).

**Lo que no cumple**
- **GET que modifica datos**: `MemberController::delete()` (línea 119) y `ClassController::delete()` (línea 111) borran con `GET ...&action=delete&id=N`, desde enlaces en `views/members/index.php:53` y `views/classes/index.php:45`. Viola la semántica HTTP del contrato.
- `store()`/`update()` de Miembros, Clases y Pagos no verifican método ni token CSRF.
- Los errores responden con **código 200** y texto (`die(...)` en `public/index.php:60, 67, 78, 90`). Solo el 403 de CSRF usa un código correcto. Un contrato HTTP estricto debe devolver 404/400/500.
- El contrato no está documentado (rutas `?controller=&action=`, métodos y respuestas).
- Los scripts de despliegue anuncian CORS con `PUT, DELETE, Authorization` (`deploy-servidor.sh:71-73, 224-232`) que la aplicación no usa.

**Corrección**
- Hacer que `MemberController`, `ClassController` y `PaymentController` hereden de `SecureController` y llamen `requireValidPost()` en `store`, `update` y `delete`; cambiar los enlaces de borrar por formularios POST con CSRF.
- En `public/index.php` usar `http_response_code(404)` para controlador o acción inexistente y `500` en el `catch`.
- Añadir una tabla de rutas (contrato) en el README.
- Quitar las cabeceras CORS (con proxy inverso no hacen falta: cliente y servidor comparten origen).

### ADR-09 – Correlación de peticiones (mencionado en CS-002) · 🔴 No cumple

**Evidencia**
- `docker/cliente.conf` no genera ni reenvía ningún identificador de petición (`X-Request-ID`).
- El servidor no registra nada propio (no hay `error_log` ni un log con ID). El único rastro es el log de acceso de Apache, que solo muestra la IP del cliente (por eso el guion del video usa `docker logs`).
- No se puede seguir una petición desde el nodo cliente hasta el servidor y la base de datos.

**Corrección**
- En el nodo cliente (Nginx): `proxy_set_header X-Request-ID $request_id;` y `add_header X-Request-ID $request_id always;`, y añadir `$request_id` al `log_format`.
- En el servidor: en `public/index.php` leer `$_SERVER['HTTP_X_REQUEST_ID']` (o generarlo si falta), devolverlo con `header('X-Request-ID: ...')` y escribirlo en cada `error_log`. En Apache, `LogFormat "... %{X-Request-ID}i"`.
- Con esto, en el video se puede mostrar el mismo ID en el log de ambos nodos.

### CS-003 (reemplazado) y CS-004 / ADR-08 · ADR-11 – Estado de la sesión · 🔴 No cumple

**Evidencia**
- `controllers/SecureController.php:14-19` usa `session_start()` y guarda el token CSRF en `$_SESSION`. Las sesiones de PHP se guardan en archivos del contenedor `servidor`: es **sesión en el servidor (estado)**, que es justamente la decisión de CS-003, ya reemplazada.
- No hay autenticación: no existen usuarios, contraseñas ni roles en `models/`, `controllers/` ni `database/schema.sql`. Cualquiera que llegue al nodo cliente puede hacer todo.
- Nota: otro hilo está transformando "Accesos" en usuarios y roles. Ese trabajo debe seguir esta decisión desde el inicio.

**Corrección (para cumplir CS-004)**
- Servidor sin estado: tras el login, emitir un **token firmado** (HMAC-SHA256 con una clave en variable de entorno, o JWT) en una cookie `HttpOnly; SameSite=Strict`, con usuario, rol y expiración. Cada petición se valida con la firma, sin leer archivos de sesión.
- CSRF sin sesión: token *double-submit* firmado (mismo valor en cookie y en campo oculto, firmado con la clave).
- Autorización por rol en el SERVIDOR (por ejemplo, un método `requireRole('admin')` en `SecureController`), nunca solo ocultando botones en la vista.
- Si el equipo decide mantener sesiones, hay que **escribir un ADR nuevo** que lo justifique y guardarlas fuera del proceso (tabla `sessions` en PostgreSQL con `session_set_save_handler`); aun así no sería CS-004 tal como está.

### CS-004 / ADR-11 – Escalado del servidor · 🔴 No cumple

**Evidencia**
- Un único servicio `servidor` con IP fija `172.30.0.10` (`docker-compose.yml:34`); el cliente apunta a esa IP fija (`cliente.conf:10`). No se puede ejecutar `--scale servidor=2`.
- Nginx no tiene `upstream` ni balanceo, ni chequeo de salud del servidor.
- Aunque se replicara, cada réplica tendría sus propias sesiones (ver punto anterior) y los formularios fallarían al cambiar de réplica.

**Corrección**
- Primero resolver la sesión sin estado (CS-004).
- Quitar la IP fija del servidor y usar el nombre del servicio: `upstream servidores { server servidor:80; }` y `proxy_pass http://servidores;` (Docker reparte entre réplicas por DNS) o listar varias réplicas.
- Añadir `healthcheck` al `servidor` y demostrar `docker compose up --scale servidor=2`.

### CS-005 / ADR-03 – Validación e integridad (el servidor es la autoridad) · 🟡 Parcial

**Lo que cumple**
- Módulos nuevos y de rutinas (Rutinas, Ejercicios, Asignaciones, Entrenamientos, Servicios, Casilleros, Dietas, Accesos, Productos): validan en el servidor con `SecureController::toInt`, `isText`, `isDate`, `toMoney`, exigen POST + CSRF y deciden todo en el servidor (por ejemplo, `AccessController` decide si se permite el ingreso).
- La base de datos refuerza la integridad: `CHECK`, `FOREIGN KEY`, `UNIQUE` e índices únicos parciales (un casillero activo por miembro, una persona "dentro" a la vez), en `database/schema.sql`.
- Las consultas usan PDO preparado y `ATTR_EMULATE_PREPARES => false`; las vistas escapan con `htmlspecialchars`.

**Lo que no cumple**
- **Pagos – el cliente decide el monto**: `PaymentController::validate()` acepta cualquier `amount > 0` que envíe el navegador y `models/Payment.php:83` lo guarda tal cual. El precio real está en `membership_types.price`, pero el servidor no lo usa. `main.js` lo rellena en el cliente, y eso no tiene valor de autoridad.
- Miembros: `registration_date` solo se valida como "no vacío" (no como fecha), `status` y `phone` no se validan; Clases y Pagos igual de laxos. Los errores de tipo terminan como excepción de PostgreSQL.
- Los mensajes de error internos llegan al cliente: `public/index.php:90` y `config/database.php:37` muestran `$e->getMessage()` (pueden revelar SQL, host o usuario de la base).

**Corrección**
- En `PaymentController::store()`: leer el tipo de membresía desde la base y usar su `price` como monto (o rechazar si difiere).
- Pasar Miembros, Clases y Pagos a `SecureController` y validar con sus helpers (`isDate`, `toInt`, listas permitidas para `status` y `payment_method`).
- Mostrar al cliente un mensaje genérico con el `X-Request-ID` y escribir el detalle solo en el log del servidor.

### CS-006 / ADR-12 · ADR-14 · ADR-15 – Inferencia de IA · ⚪ No aplica

La aplicación no ejecuta ningún modelo de IA ni en cliente ni en servidor. Si el curso exige este ADR, el equipo debe dejar escrito "no aplica en esta versión" o, si se agrega algo (por ejemplo, sugerir rutinas), decidir y documentar que la inferencia corre en el SERVIDOR, coherente con cliente delgado.

### Modo sin conexión y sincronización (ADR-03 · ADR-04) · ⚪ No aplica

No se desarrolla según la tabla, y la solución es coherente: no hay Service Worker ni almacenamiento local de datos. Sin red, el cliente no opera, y eso es lo esperado con un cliente delgado.

---

## 3. Hallazgos transversales de despliegue

| # | Hallazgo | Evidencia | Corrección |
|---|---|---|---|
| T1 | Los "dos nodos" de Docker corren **en una sola máquina** (misma red bridge). Sirve para demostrar, pero no es la ejecución en dos equipos que pide la tarea. | `docker/docker-compose.yml` | Ver anexo: dividir en un compose para cada máquina. |
| T2 | La guía manual expone PostgreSQL a la red (`listen_addresses = '*'`). | `DESPLIEGUE_DOS_NODOS.md:319-330` | Dejar PostgreSQL solo en `localhost` del servidor. Docker ya lo hace bien (red `datos` interna). |
| T3 | Sin HTTPS entre el navegador y el cliente ni entre los nodos. | `cliente.conf` (solo `listen 80`) | Aceptable en laboratorio; documentarlo como riesgo en un ADR. |
| T4 | Usuario por defecto de la base `xavicrip` y contraseña vacía si falta `DB_PASS`. | `config/database.php` | Exigir variables de entorno y fallar si no existen (como hace el compose con `DB_PASS:?`). |
| T5 | Si el puerto del servidor se publica, un navegador podría saltarse el nodo cliente. | Anexo | En la máquina servidor, permitir el puerto solo desde la IP del cliente (firewall). |

---

## 4. Anexo: ejecutar en dos máquinas (tú = CLIENTE, tu compañero = SERVIDOR)

> Propuesta **no probada** en esta auditoría (no se cambió el código). Ambas máquinas en la misma red (misma WiFi o LAN), con Docker instalado.

**Máquina del compañero (SERVIDOR + base de datos)**

1. Copiar la carpeta del proyecto. Crear `docker/compose-servidor.yml` con los servicios `db` y `servidor` del compose actual, quitando la IP fija y publicando el puerto:
   ```yaml
   servidor:
     # ...igual que en docker-compose.yml, sin ipv4_address
     ports:
       - "8000:80"
   ```
2. Levantar: `export DB_PASS=...; docker compose -p gimnasio -f docker/compose-servidor.yml up -d --build`
3. Averiguar su IP (`ipconfig` en Windows, `ipconfig getifaddr en0` en macOS, `hostname -I` en Linux) y pasártela.
4. Permitir el puerto 8000 en el firewall **solo desde tu IP** (T5).

**Tu máquina (CLIENTE)**

1. Copiar `docker/cliente.conf` y cambiar el destino:
   ```nginx
   proxy_pass http://IP_DEL_SERVIDOR:8000;
   proxy_set_header X-Request-ID $request_id;   # ADR-09
   ```
2. Crear `docker/compose-cliente.yml` solo con el servicio `cliente` (Nginx, `ports: "8080:80"`, sin `depends_on` ni red fija).
3. Levantar y abrir `http://localhost:8080`.

**Prueba para el video:** con `docker logs -f` en la máquina servidor se ve que cada clic llega desde **tu IP**, no desde un navegador directo. Si se aplica ADR-09, el mismo `X-Request-ID` aparece en los logs de ambas máquinas.

---

## 5. Prioridad sugerida de correcciones

1. **CS-005**: monto de pagos desde el servidor; Miembros, Clases y Pagos con POST + CSRF + validación (rápido y visible).
2. **CS-004 (sesión)**: token firmado sin estado; coordinarlo con el trabajo de usuarios y roles.
3. **ADR-09**: `X-Request-ID` en Nginx y PHP.
4. **CS-004 (escalado)**: `upstream` + `--scale servidor=2`.
5. **CS-001/CS-002**: retirar el cliente `fetch` de `deploy-cliente.sh`, códigos HTTP correctos y documentar el contrato.
6. Escribir los ADR (CS-001…CS-006) dentro del proyecto (`docs/adr/`) para que la próxima auditoría tenga una fuente oficial.
