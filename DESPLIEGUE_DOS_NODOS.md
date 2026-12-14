# Despliegue en Dos Nodos — Arquitectura A (PHP + MVC + SSR + Nginx Reverse Proxy)

Esta guía documenta la configuración oficial del despliegue distribuido en dos nodos independientes conforme a la **Arquitectura A**, aprobada en la Fase 2 y preparada en la Fase 3.

---

## 1. Arquitectura de dos nodos

```text
Navegador Web
   │ HTTP / HTTPS (Puerto 80 / 443)
   ▼
┌──────────────────────────────────────────┐
│ NODO 1 — Cliente / Reverse Proxy         │
│ IP ejemplo: 192.168.1.10                 │
│ - Nginx Reverse Proxy únicamente         │
│ - SIN PHP, SIN PHP-FPM                   │
│ - SIN PostgreSQL, SIN credenciales de BD │
└───────────────────┬──────────────────────┘
                    │ HTTP Proxy Pass (IP Nodo 2:80)
                    ▼
┌──────────────────────────────────────────┐
│ NODO 2 — Servidor de Aplicación          │
│ IP ejemplo: 192.168.1.20                 │
│ - Nginx + PHP-FPM (PHP 8.x)              │
│ - Front Controller (public/index.php)    │
│ - Controladores, Modelos PDO, Vistas SSR │
│ - PostgreSQL 14+ (SOLO 127.0.0.1:5432)   │
└──────────────────────────────────────────┘
```

**Reglas arquitectónicas obligatorias**:
- No se utiliza `fetch()`, AJAX, CORS ni una API REST entre nodos.
- Las cookies de sesión PHP (`GYMSESSID`) y las redirecciones PRG (`302 Location: /index.php?...`) viajan de forma transparente a través del Reverse Proxy del Nodo 1.
- PostgreSQL escucha **exclusivamente en `localhost`** dentro del Nodo 2.

---

## 2. Puertos y reglas de firewall

| Nodo | Puerto | Origen permitido | Acción | Propósito |
| :--- | :---: | :--- | :---: | :--- |
| **Nodo 1** | `80/tcp`, `443/tcp` | Red de clientes / navegadores | `ALLOW` | Acceso HTTP/HTTPS de usuarios |
| **Nodo 2** | `80/tcp` *(o puerto interno configurado)* | **Solo `IP_NODO_1`** | `ALLOW` | Tráfico desde el Reverse Proxy |
| **Nodo 2** | `5432/tcp` | Cualquier origen externo | **`DENY`** | Aislamiento total de PostgreSQL |

```bash
# Firewall en NODO 1 (Ubuntu/Debian con UFW)
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw enable

# Firewall en NODO 2 (Ubuntu/Debian con UFW)
sudo ufw allow from 192.168.1.10 to any port 80 proto tcp
sudo ufw deny 5432/tcp
sudo ufw enable
```

---

## 3. Configuración del NODO 1 (Nginx Reverse Proxy)

### 3.1. Aprovisionamiento automático con `deploy-cliente.sh`

```bash
# Vista previa sin modificar el sistema (--dry-run)
./deploy-cliente.sh 192.168.1.20 80 192.168.1.10 --dry-run

# Aplicación real en el Nodo 1 (requiere Nginx instalado)
./deploy-cliente.sh 192.168.1.20 80 192.168.1.10
```

### 3.2. Directivas clave de Nginx en Nodo 1
- `upstream gym_nodo2_backend { server 192.168.1.20:80; }`
- `proxy_pass http://gym_nodo2_backend;`
- `proxy_set_header Host $http_host;`
- `proxy_set_header X-Real-IP $remote_addr;`
- `proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;`
- `proxy_set_header X-Forwarded-Proto $scheme;`
- `proxy_redirect http://192.168.1.20/ /;`
- `server_tokens off;` + cabeceras `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`.
- En entornos con certificado TLS (ej. Certbot / certificado interno), habilitar bloque `listen 443 ssl` y configurar `SESSION_COOKIE_SECURE=true` en el Nodo 2.

---

## 4. Configuración del NODO 2 (Nginx + PHP-FPM + PostgreSQL)

### 4.1. Variables de entorno (`.env` fuera de Git)

Copiar `.env.example` a `/var/www/gimnasio/servidor/.env` con permisos `chmod 640` (propietario `www-data:www-data`):

```env
APP_ENV=production
DB_HOST=127.0.0.1
DB_PORT=5432
DB_NAME=gimnasio_db
DB_USER=gimnasio_user
DB_PASS=CONTRASEÑA_FUERTE_DE_BD
SESSION_NAME=GYMSESSID
SESSION_COOKIE_SECURE=false
SESSION_LIFETIME=3600
```

*(También pueden inyectarse mediante directivas `env[DB_*]` en el pool de PHP-FPM `/etc/php/8.1/fpm/pool.d/www.conf`, con `clear_env = no` si se leen desde el entorno.)*

### 4.2. Configuración obligatoria de PostgreSQL (exclusivo local)

En `/etc/postgresql/14/main/postgresql.conf`:
```conf
listen_addresses = 'localhost'
```

En `/etc/postgresql/14/main/pg_hba.conf`:
```conf
local   all             postgres                                peer
host    gimnasio_db     gimnasio_user   127.0.0.1/32            scram-sha-256
host    gimnasio_db     gimnasio_user   ::1/128                 scram-sha-256
```

Reiniciar PostgreSQL y aplicar el esquema idempotente:
```bash
sudo systemctl restart postgresql
psql -h 127.0.0.1 -U gimnasio_user -d gimnasio_db -v ON_ERROR_STOP=1 -f /var/www/gimnasio/servidor/database/schema.sql
```

Inicializar el primer administrador sin hardcodear secretos:
```bash
INITIAL_ADMIN_EMAIL=admin@gimnasio.local \
INITIAL_ADMIN_PASSWORD='CambiaEstaClave2026' \
php /var/www/gimnasio/servidor/database/seed_users.php
```

### 4.3. Aprovisionamiento con `deploy-servidor.sh`

```bash
# Vista previa de la configuración Nginx sin tocar archivos del sistema
./deploy-servidor.sh 192.168.1.10 80 --dry-run

# Aplicación real en Nodo 2
./deploy-servidor.sh 192.168.1.10 80
```

La configuración generada para Nginx en Nodo 2:
- Establece `root /var/www/gimnasio/servidor/public;` y `try_files $uri =404;` en `location ~ \.php$`.
- Pasa únicamente archivos `.php` a PHP-FPM (`unix:/run/php/php8.1-fpm.sock` en Linux o `127.0.0.1:9000` en macOS).
- Restringe HTTP con `allow <IP_NODO_1>; allow 127.0.0.1; deny all;`.
- Bloquea acceso HTTP a `/.` y a `/(config|models|controllers|views|database|tests)/`.

---

## 5. Comprobaciones de conectividad y evidencias de evaluación

1. **Identificación de IPs**: ejecutar `ip addr` en Nodo 1 (`192.168.1.10`) y Nodo 2 (`192.168.1.20`).
2. **Conectividad HTTP Nodo 1 -> Nodo 2**:
   ```bash
   # Desde navegador o cliente apuntando al Nodo 1
   curl -i http://192.168.1.10/index.php
   ```
   Debe responder `HTTP/1.1 200 OK` (pantalla de inicio de sesión) sin exponer la IP `192.168.1.20` en encabezados ni enlaces.
3. **Correlación de logs**: verificar que una misma petición aparezca simultáneamente en:
   - Nodo 1: `/var/log/nginx/gimnasio-nodo1-access.log`
   - Nodo 2: `/var/log/nginx/gimnasio-nodo2-access.log`
4. **Aislamiento verificado de PostgreSQL**:
   ```bash
   # Ejecutado desde NODO 1 — DEBE fallar / rechazar conexión
   nc -zv -w 3 192.168.1.20 5432
   ```
5. **Ausencia de PHP en Nodo 1**:
   ```bash
   # Ejecutado en NODO 1 — no debe existir php-fpm ni archivos .php de la aplicación
   pgrep -a php-fpm || echo "Correcto: sin PHP-FPM en Nodo 1"
   ```
