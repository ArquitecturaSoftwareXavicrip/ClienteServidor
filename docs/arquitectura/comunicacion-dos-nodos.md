# Comunicación y Despliegue en Dos Nodos (Arquitectura A)

## 1. Objetivo

Definir el contrato de comunicación HTTP, red y seguridad entre los dos nodos independientes del proyecto bajo la **Arquitectura A (PHP + MVC + SSR + Nginx Reverse Proxy)**, corrigiendo la incoherencia detectada en la auditoría de Fase 1 respecto a `DESPLIEGUE_DOS_NODOS.md`, `deploy-cliente.sh` y `deploy-servidor.sh`.

> **Importante**: En la Fase 2 **no se modifican** los scripts de despliegue ni la configuración de Nginx. Este documento establece la especificación que deberá implementarse en el incremento de infraestructura de dos nodos.

---

## 2. Topología de dos nodos

| Atributo | Nodo 1 — Cliente / Reverse Proxy | Nodo 2 — Servidor de Aplicación |
| :--- | :--- | :--- |
| **Rol arquitectónico** | Punto de entrada HTTP al cliente (Reverse Proxy) | Ejecución de lógica de negocio, SSR y persistencia |
| **IP de ejemplo** | `192.168.1.10` *(ajustable a la red de prueba)* | `192.168.1.20` *(ajustable a la red de prueba)* |
| **Servicios activos** | Nginx (puerto `80` / `443`) | Nginx (puerto `80` o interno `8080`) + PHP-FPM + PostgreSQL (`127.0.0.1:5432`) |
| **Código PHP presente** | **Ninguno** | Aplicación completa (`public/`, `controllers/`, `models/`, `views/`, `config/`) |
| **Acceso a PostgreSQL** | **Prohibido** (sin credenciales, sin red al puerto `5432`) | **Exclusivo local** (`127.0.0.1:5432` / socket Unix) |
| **Exposición hacia navegador** | Única IP pública/visible para el usuario | Preferiblemente accesible solo desde la IP del Nodo 1 por firewall |

---

## 3. Flujo de comunicación paso a paso

```mermaid
sequenceDiagram
    autonumber
    actor U as Usuario / Navegador
    participant N1 as Nodo 1: Nginx Reverse Proxy (IP_NODO_1)
    participant N2 as Nodo 2: Nginx + PHP-FPM (IP_NODO_2)
    participant PG as Nodo 2: PostgreSQL (127.0.0.1:5432)

    U->>N1: HTTP GET/POST http://IP_NODO_1/index.php?controller=...&action=...
    Note over N1: Preserva método, query, body, cookies<br/>Agrega Host, X-Real-IP, X-Forwarded-For, X-Forwarded-Proto
    N1->>N2: proxy_pass http://IP_NODO_2
    Note over N2: Front Controller -> Auth/CSRF -> Controlador -> Modelo
    N2->>PG: Consulta SQL parametrizada (PDO local)
    PG-->>N2: Filas / Confirmación de transacción
    Note over N2: Renderiza vista HTML completa (SSR) o Redirect 302
    N2-->>N1: Respuesta HTTP (Status, Set-Cookie, Location o HTML)
    Note over N1: Conserva status, cookies y reescribe Location si aplica
    N1-->>U: Respuesta HTTP final al navegador
```

### Reglas del protocolo de comunicación
1. **Protocolo exclusivo entre nodos**: HTTP (o HTTPS en producción) reenviado por proxy inverso.
2. **Prohibición de mecanismos SPA entre nodos**: no se utiliza `fetch()`, AJAX ni encabezados CORS para comunicar Nodo 1 con Nodo 2, porque para el navegador todo el tráfico comparte el mismo origen (`http://IP_NODO_1`).
3. **Preservación de sesiones PHP**:
   - Las cookies `PHPSESSID` emitidas por PHP-FPM en el Nodo 2 (`Set-Cookie`) viajan a través del Nodo 1 hacia el navegador y regresan automáticamente en cada petición (`Cookie`) al ser el mismo origen.
4. **Preservación de redirecciones PRG (`302 Found`)**:
   - Los controladores emitirán redirecciones relativas (`/index.php?controller=...&action=index`).
   - Nginx en el Nodo 1 configurará `proxy_redirect` para asegurar que nunca se filtre `IP_NODO_2` en el encabezado `Location`.
5. **Preservación de métodos y códigos HTTP**:
   - Métodos `GET` y `POST`, parámetros de formulario, multipart (si llegara a usarse) y códigos (`200`, `302`, `400`, `401`, `403`, `404`, `405`, `500`) se trasladan fielmente entre nodos.
6. **Activos estáticos (`/assets/css/`, `/assets/js/`)**:
   - Pueden ser proxificados desde el Nodo 2 (opción más simple y consistente con cero código de app en Nodo 1) o cacheados en el Nginx del Nodo 1 mediante `proxy_cache`. En ambos casos el navegador los solicita a `http://IP_NODO_1/assets/...`.

---

## 4. Especificación de configuración de Nginx (Referencia para Fase 3+)

### 4.1. Nodo 1 — Nginx Reverse Proxy (referencia)
Requisitos que deberá cumplir la configuración de Nginx del Nodo 1:
- Escuchar en `80` (y `443` si hay certificado TLS).
- Definir `upstream gym_backend { server <IP_NODO_2>:<PUERTO_NODO_2>; }`.
- En `location /`:
  - `proxy_pass http://gym_backend;`
  - `proxy_http_version 1.1;`
  - `proxy_set_header Host $http_host;`
  - `proxy_set_header X-Real-IP $remote_addr;`
  - `proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;`
  - `proxy_set_header X-Forwarded-Proto $scheme;`
  - `proxy_redirect http://<IP_NODO_2>/ /;`
  - Timeouts explícitos (`proxy_connect_timeout`, `proxy_read_timeout`, `proxy_send_timeout`).
- Encabezados de seguridad (`X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`).
- `server_tokens off;` para ocultar versión de Nginx.

### 4.2. Nodo 2 — Nginx + PHP-FPM + PostgreSQL (referencia)
Requisitos que deberá cumplir la configuración del Nodo 2:
- `root /var/www/gimnasio/servidor/public;` y `index index.php;`.
- Bloquear acceso directo a archivos ocultos (`/.`) y directorios fuera de `public/` (`config`, `models`, `controllers`, `views`, `database`).
- Enviar únicamente `*.php` al socket/puerto de `php-fpm` con `try_files $uri =404;` (previniendo ejecución de archivos arbitrarios).
- Opcionalmente restringir a nivel de Nginx (`allow <IP_NODO_1>; deny all;`) además del firewall del sistema operativo.
- **PostgreSQL**:
  - `postgresql.conf`: `listen_addresses = 'localhost'` (nunca `'*'`).
  - `pg_hba.conf`: permitir únicamente `127.0.0.1/32` y `::1/128` con `scram-sha-256` (o `md5` según versión).
  - Credenciales inyectadas mediante variables de entorno del pool PHP-FPM (`env[DB_HOST]`, `env[DB_NAME]`, `env[DB_USER]`, `env[DB_PASS]`, `env[DB_PORT]`) o archivo `.env` fuera de `public/` con permisos `640` no versionado en Git.

---

## 5. Requisitos de red y firewall para la demostración académica

Para demostrar fehacientemente la arquitectura distribuida en dos nodos durante la evaluación:

1. **Identificación de IPs de ambos nodos**:
   - Verificar con `ip addr` / `ifconfig` la IP distinta de Nodo 1 y Nodo 2 (dos máquinas físicas, dos VMs o dos contenedores/hosts en red privada).
2. **Reglas de firewall**:
   - **Nodo 1**: permitir entrada en puerto `80`/`443` desde clientes; permitir salida hacia `IP_NODO_2:80` (o puerto configurado).
   - **Nodo 2**: permitir entrada en puerto `80` **únicamente desde `IP_NODO_1`**; **denegar entrada en puerto `5432` desde toda interfaz de red externa**.
3. **Evidencias obligatorias de demostración**:
   - **Evidencia 1 (Navegación vía Nodo 1)**: abrir `http://<IP_NODO_1>/index.php` en el navegador y operar formularios `GET`/`POST` (creación, edición, consulta, redirección PRG y sesión activa).
   - **Evidencia 2 (Tráfico entre nodos)**: mostrar simultáneamente los `access.log` de Nginx en Nodo 1 y en Nodo 2 registrando la misma petición con `X-Forwarded-For` y código `200`/`302`.
   - **Evidencia 3 (Aislamiento de PostgreSQL)**: ejecutar desde Nodo 1 un intento de conexión al puerto `5432` del Nodo 2 (`nc -zv <IP_NODO_2> 5432` o `psql -h <IP_NODO_2>`) y demostrar que la conexión es **rechazada/bloqueada**, mientras la aplicación desde Nodo 2 opera normalmente contra `127.0.0.1:5432`.
   - **Evidencia 4 (Ausencia de PHP en Nodo 1)**: confirmar en Nodo 1 que no existen procesos `php-fpm` ni código PHP de la aplicación ni credenciales de BD.

---

## 6. Correcciones pendientes sobre scripts existentes (para Fase 3+)

Cuando se habilite la fase de infraestructura, deberán reemplazarse o corregirse:
- `deploy-cliente.sh`: dejar de generar `index.html` + `client.js` con `fetch()`/CORS; en su lugar, aprovisionar y validar la configuración Nginx Reverse Proxy del Nodo 1 apuntando a `IP_NODO_2`.
- `deploy-servidor.sh`: corregir `USE_SUDO` sin definir, eliminar reglas CORS innecesarias, eliminar la expansión rota de `$1` en `.htaccess`, evitar copiar subdirectorios hardcodeados y configurar PostgreSQL en `localhost` + variables de entorno.
- `DESPLIEGUE_DOS_NODOS.md`: alinear la guía paso a paso con la Arquitectura A.
