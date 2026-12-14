#!/bin/bash

# Script de aprovisionamiento para NODO 2 — Servidor de Aplicación (Arquitectura A)
#
# Stack del Nodo 2:
#   Nginx + PHP-FPM (PHP 8.x) + Aplicación MVC SSR + PostgreSQL escuchando SOLO en localhost.
#
# Uso:
#   ./deploy-servidor.sh <IP_NODO_1> [PUERTO_NODO_2] [--dry-run]
# Ejemplo:
#   ./deploy-servidor.sh 192.168.1.10 80

set -euo pipefail

GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
BLUE='\033[0;34m'
NC='\033[0m'

CLIENT_IP="${1:-}"
LISTEN_PORT="${2:-80}"
DRY_RUN="${3:-}"
SERVIDOR_DIR="/var/www/gimnasio/servidor"

if [ -z "$CLIENT_IP" ]; then
    echo -e "${RED}Error: debes indicar la IP autorizada del Nodo 1 (Reverse Proxy).${NC}"
    echo "Uso: $0 <IP_NODO_1> [PUERTO_NODO_2] [--dry-run]"
    echo "Ejemplo: $0 192.168.1.10 80"
    exit 1
fi

if ! [[ "$LISTEN_PORT" =~ ^[0-9]+$ ]] || [ "$LISTEN_PORT" -lt 1 ] || [ "$LISTEN_PORT" -gt 65535 ]; then
    echo -e "${RED}Error: PUERTO_NODO_2 inválido ($LISTEN_PORT).${NC}"
    exit 1
fi

# Detectar usuario del servidor web y privilegios
USE_SUDO="sudo"
if [[ "$OSTYPE" == "darwin"* ]]; then
    WEB_USER="_www"
    WEB_GROUP="_www"
elif [ -f /etc/debian_version ]; then
    WEB_USER="www-data"
    WEB_GROUP="www-data"
elif [ -f /etc/redhat-release ]; then
    WEB_USER="nginx"
    WEB_GROUP="nginx"
else
    WEB_USER="$(whoami)"
    WEB_GROUP="$(whoami)"
    USE_SUDO=""
fi

PHP_VERSION="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;' 2>/dev/null || echo '8.1')"
if [[ "$OSTYPE" == "darwin"* ]]; then
    FASTCGI_PASS="127.0.0.1:9000"
else
    FASTCGI_PASS="unix:/run/php/php${PHP_VERSION}-fpm.sock"
fi

NGINX_TMP="$(mktemp)"
trap 'rm -f "$NGINX_TMP"' EXIT

cat > "$NGINX_TMP" << EOF
# Configuración Nginx — NODO 2 (Servidor de Aplicación PHP-FPM + MVC SSR)
# Generado por deploy-servidor.sh para Proyecto-Gym (Arquitectura A)

server {
    listen ${LISTEN_PORT};
    server_name _;

    server_tokens off;
    root ${SERVIDOR_DIR}/public;
    index index.php;

    # Restringir tráfico HTTP al Reverse Proxy (Nodo 1) y loopback local
    allow ${CLIENT_IP};
    allow 127.0.0.1;
    allow ::1;
    deny all;

    access_log /var/log/nginx/gimnasio-nodo2-access.log;
    error_log  /var/log/nginx/gimnasio-nodo2-error.log;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ \.php\$ {
        try_files \$uri =404;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME \$document_root\$fastcgi_script_name;
        fastcgi_pass ${FASTCGI_PASS};
    }

    # Denegar acceso HTTP a archivos ocultos o carpetas internas
    location ~ /\. {
        deny all;
    }

    location ~ ^/(config|models|controllers|views|database|tests)/ {
        deny all;
    }
}
EOF

echo -e "${BLUE}====================================================${NC}"
echo -e "${BLUE}  Aprovisionamiento NODO 2 — Servidor de Aplicación${NC}"
echo -e "${BLUE}====================================================${NC}"
echo "  Directorio destino:     ${SERVIDOR_DIR}"
echo "  IP Nodo 1 autorizada:   ${CLIENT_IP}"
echo "  Puerto HTTP Nodo 2:     ${LISTEN_PORT}"
echo "  PHP-FPM upstream:       ${FASTCGI_PASS}"
echo ""

if [ "$DRY_RUN" = "--dry-run" ]; then
    echo -e "${YELLOW}[DRY-RUN] Configuración Nginx generada:${NC}"
    cat "$NGINX_TMP"
    exit 0
fi

# 1. Crear estructura y copiar código de la aplicación (sin .env con secretos)
echo -e "${YELLOW}[1/5] Copiando aplicación MVC a ${SERVIDOR_DIR}...${NC}"
$USE_SUDO mkdir -p "$SERVIDOR_DIR"
for dir in config models controllers views public database; do
    if [ ! -d "$dir" ]; then
        echo -e "${RED}Error: falta el directorio obligatorio $dir.${NC}"
        exit 1
    fi
    $USE_SUDO rm -rf "${SERVIDOR_DIR:?}/${dir}"
    $USE_SUDO cp -r "$dir" "${SERVIDOR_DIR}/"
done

if [ ! -f "${SERVIDOR_DIR}/.env" ] && [ -f ".env.example" ]; then
    $USE_SUDO cp ".env.example" "${SERVIDOR_DIR}/.env"
    echo -e "${YELLOW}  Se creó ${SERVIDOR_DIR}/.env a partir de .env.example. Configura credenciales reales antes de iniciar.${NC}"
fi

# 2. Permisos restrictivos
echo -e "${YELLOW}[2/5] Configurando permisos...${NC}"
if id "$WEB_USER" >/dev/null 2>&1; then
    $USE_SUDO chown -R "${WEB_USER}:${WEB_GROUP}" "$SERVIDOR_DIR"
fi
$USE_SUDO chmod -R 755 "$SERVIDOR_DIR"
if [ -f "${SERVIDOR_DIR}/.env" ]; then
    $USE_SUDO chmod 640 "${SERVIDOR_DIR}/.env"
fi

# 3. Validar/aplicar esquema PostgreSQL local (solo localhost)
echo -e "${YELLOW}[3/5] Verificando esquema PostgreSQL local...${NC}"
if command -v psql >/dev/null 2>&1; then
    if pg_isready -h 127.0.0.1 -p 5432 >/dev/null 2>&1; then
        echo -e "${GREEN}  PostgreSQL activo en 127.0.0.1:5432.${NC}"
        echo "  Aplica el esquema idempotente con:"
        echo "    psql -h 127.0.0.1 -U <DB_USER> -d gimnasio_db -v ON_ERROR_STOP=1 -f ${SERVIDOR_DIR}/database/schema.sql"
    else
        echo -e "${YELLOW}  PostgreSQL no responde en 127.0.0.1:5432. Asegúrate de iniciar el servicio local.${NC}"
    fi
else
    echo -e "${YELLOW}  psql no encontrado. Instala PostgreSQL 14+ localmente en el Nodo 2.${NC}"
fi

# 4. Instalar configuración Nginx
echo -e "${YELLOW}[4/5] Instalando configuración Nginx del Nodo 2...${NC}"
if command -v nginx >/dev/null 2>&1; then
    if [ -d "/etc/nginx/sites-available" ]; then
        $USE_SUDO cp "$NGINX_TMP" /etc/nginx/sites-available/gimnasio-nodo2
        $USE_SUDO ln -sf /etc/nginx/sites-available/gimnasio-nodo2 /etc/nginx/sites-enabled/gimnasio-nodo2
        $USE_SUDO nginx -t
        $USE_SUDO systemctl reload nginx || $USE_SUDO nginx -s reload
    elif [ -d "/etc/nginx/conf.d" ]; then
        $USE_SUDO cp "$NGINX_TMP" /etc/nginx/conf.d/gimnasio-nodo2.conf
        $USE_SUDO nginx -t
        $USE_SUDO systemctl reload nginx || $USE_SUDO nginx -s reload
    elif [ -d "/opt/homebrew/etc/nginx/servers" ]; then
        cp "$NGINX_TMP" /opt/homebrew/etc/nginx/servers/gimnasio-nodo2.conf
        nginx -t
    else
        echo -e "${YELLOW}  Directorio de Nginx no reconocido; configura manualmente usando la plantilla generada.${NC}"
    fi
else
    echo -e "${YELLOW}  Nginx no instalado todavía.${NC}"
fi

# 5. Recordatorio obligatorio de endurecimiento de PostgreSQL y firewall
echo -e "${YELLOW}[5/5] Verificaciones obligatorias de seguridad en Nodo 2:${NC}"
echo "  1. postgresql.conf -> listen_addresses = 'localhost'"
echo "  2. pg_hba.conf     -> permitir solo 127.0.0.1/32 y ::1/128 (scram-sha-256)"
echo "  3. Firewall (UFW)  -> sudo ufw allow from ${CLIENT_IP} to any port ${LISTEN_PORT} proto tcp"
echo "                        sudo ufw deny 5432/tcp"
echo "  4. Crear usuario admin inicial sin hardcodear secretos:"
echo "     INITIAL_ADMIN_EMAIL=admin@gimnasio.local INITIAL_ADMIN_PASSWORD='<clave>' php ${SERVIDOR_DIR}/database/seed_users.php"
echo ""
echo -e "${GREEN}Aprovisionamiento del Nodo 2 completado.${NC}"
