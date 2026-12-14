#!/bin/bash

# Script de aprovisionamiento para NODO 1 — Cliente / Reverse Proxy (Arquitectura A)
#
# Responsabilidad exclusiva del Nodo 1:
#   Nginx como Reverse Proxy hacia el Nodo 2 (IP del servidor de aplicación).
#   NO instala PHP, NO instala PHP-FPM, NO instala PostgreSQL, NO almacena credenciales de BD.
#
# Uso:
#   ./deploy-cliente.sh <IP_NODO_2> [PUERTO_NODO_2] [DOMINIO_O_IP_NODO_1] [--dry-run]
# Ejemplo:
#   ./deploy-cliente.sh 192.168.1.20 8080 192.168.1.10

set -euo pipefail

GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
BLUE='\033[0;34m'
NC='\033[0m'

SERVER_IP="${1:-}"
SERVER_PORT="${2:-80}"
SERVER_NAME="${3:-_}"
DRY_RUN="${4:-}"

if [ -z "$SERVER_IP" ]; then
    echo -e "${RED}Error: debes indicar la IP del Nodo 2 (Servidor de Aplicación).${NC}"
    echo "Uso: $0 <IP_NODO_2> [PUERTO_NODO_2] [SERVER_NAME_NODO_1] [--dry-run]"
    echo "Ejemplo: $0 192.168.1.20 80 192.168.1.10"
    exit 1
fi

if ! [[ "$SERVER_PORT" =~ ^[0-9]+$ ]] || [ "$SERVER_PORT" -lt 1 ] || [ "$SERVER_PORT" -gt 65535 ]; then
    echo -e "${RED}Error: PUERTO_NODO_2 inválido ($SERVER_PORT).${NC}"
    exit 1
fi

echo -e "${BLUE}====================================================${NC}"
echo -e "${BLUE}  Aprovisionamiento NODO 1 — Nginx Reverse Proxy${NC}"
echo -e "${BLUE}  Arquitectura A (Sin PHP ni PostgreSQL en Nodo 1)${NC}"
echo -e "${BLUE}====================================================${NC}"
echo "  Backend autorizado (Nodo 2): http://${SERVER_IP}:${SERVER_PORT}"
echo "  Server Name (Nodo 1):        ${SERVER_NAME}"
echo ""

CONFIG_TMP="$(mktemp)"
trap 'rm -f "$CONFIG_TMP"' EXIT

cat > "$CONFIG_TMP" << EOF
# Configuración Nginx — NODO 1 (Cliente / Reverse Proxy)
# Generado por deploy-cliente.sh para Proyecto-Gym (Arquitectura A)

upstream gym_nodo2_backend {
    server ${SERVER_IP}:${SERVER_PORT};
    keepalive 16;
}

server {
    listen 80;
    server_name ${SERVER_NAME};

    server_tokens off;

    # Cabeceras HTTP de seguridad en el borde (Nodo 1)
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    access_log /var/log/nginx/gimnasio-nodo1-access.log;
    error_log  /var/log/nginx/gimnasio-nodo1-error.log;

    location / {
        proxy_pass http://gym_nodo2_backend;
        proxy_http_version 1.1;

        # Preservar identidad del cliente, host original y protocolo para sesiones/PRG
        proxy_set_header Host \$http_host;
        proxy_set_header X-Real-IP \$remote_addr;
        proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto \$scheme;
        proxy_set_header Connection "";

        # Evitar exposición de la IP interna del Nodo 2 en redirecciones Location
        proxy_redirect http://${SERVER_IP}:${SERVER_PORT}/ /;
        proxy_redirect http://${SERVER_IP}/ /;

        proxy_connect_timeout 10s;
        proxy_send_timeout 30s;
        proxy_read_timeout 30s;
    }
}
EOF

if [ "$DRY_RUN" = "--dry-run" ]; then
    echo -e "${YELLOW}[DRY-RUN] Configuración Nginx generada:${NC}"
    cat "$CONFIG_TMP"
    exit 0
fi

if ! command -v nginx >/dev/null 2>&1; then
    echo -e "${RED}Error: Nginx no está instalado en este nodo.${NC}"
    echo "Instala Nginx primero (Ubuntu/Debian: sudo apt-get install -y nginx | macOS: brew install nginx)."
    exit 1
fi

NGINX_TARGET=""
NGINX_ENABLED=""
USE_SUDO="sudo"

if [ -d "/etc/nginx/sites-available" ]; then
    NGINX_TARGET="/etc/nginx/sites-available/gimnasio-nodo1"
    NGINX_ENABLED="/etc/nginx/sites-enabled/gimnasio-nodo1"
elif [ -d "/etc/nginx/conf.d" ]; then
    NGINX_TARGET="/etc/nginx/conf.d/gimnasio-nodo1.conf"
elif [ -d "/opt/homebrew/etc/nginx/servers" ]; then
    NGINX_TARGET="/opt/homebrew/etc/nginx/servers/gimnasio-nodo1.conf"
    USE_SUDO=""
elif [ -d "/usr/local/etc/nginx/servers" ]; then
    NGINX_TARGET="/usr/local/etc/nginx/servers/gimnasio-nodo1.conf"
    USE_SUDO=""
else
    echo -e "${RED}Error: no se reconoció el directorio de configuración de Nginx.${NC}"
    exit 1
fi

if [ -n "$USE_SUDO" ]; then
    sudo cp "$CONFIG_TMP" "$NGINX_TARGET"
    if [ -n "$NGINX_ENABLED" ]; then
        sudo ln -sf "$NGINX_TARGET" "$NGINX_ENABLED"
    fi
    sudo nginx -t
    if command -v systemctl >/dev/null 2>&1; then
        sudo systemctl reload nginx
    else
        sudo nginx -s reload
    fi
else
    cp "$CONFIG_TMP" "$NGINX_TARGET"
    nginx -t
    nginx -s reload || true
fi

echo -e "${GREEN}Configuración Nginx Reverse Proxy instalada en: ${NGINX_TARGET}${NC}"
echo ""
echo -e "${BLUE}Verificaciones recomendadas en Nodo 1:${NC}"
echo "  1. Comprobar respuesta HTTP hacia Nodo 2: curl -I http://localhost/index.php"
echo "  2. Verificar firewall (solo 80/443 abiertos): sudo ufw allow 80/tcp && sudo ufw allow 443/tcp"
echo "  3. Confirmar aislamiento de PostgreSQL (debe fallar/rechazar): nc -zv ${SERVER_IP} 5432"
