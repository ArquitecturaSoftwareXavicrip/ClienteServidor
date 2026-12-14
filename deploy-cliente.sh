#!/bin/bash
#
# Despliegue del NODO CLIENTE sin Docker (Linux / macOS).
#
# CS-001 (cliente delgado): el nodo CLIENTE NO tiene lógica ni genera páginas. Es un Nginx que
#   1) entrega los archivos estáticos (CSS/JS) y
#   2) reenvía TODAS las demás peticiones al nodo SERVIDOR (proxy inverso), que genera el HTML.
# Como el navegador solo habla con el CLIENTE, no hace falta CORS (mismo origen, CS-002).
# ADR-09: Nginx crea un X-Request-ID por petición y lo envía al SERVIDOR.
# CS-004: se pueden indicar varias réplicas del SERVIDOR; Nginx reparte entre ellas.
#
# Uso:  ./deploy-cliente.sh IP_SERVIDOR [PUERTO] [PUERTO_REPLICA_2]
#       ./deploy-cliente.sh 192.168.1.20 8000 8001
#
# La forma recomendada sigue siendo Docker: ver GUIA_DOS_EQUIPOS.md

set -e

GREEN='\033[0;32m'; YELLOW='\033[1;33m'; RED='\033[0;31m'; NC='\033[0m'

SERVER_IP="${1:?Indique la IP del nodo SERVIDOR, por ejemplo: ./deploy-cliente.sh 192.168.1.20 8000}"
SERVER_PORT="${2:-80}"
SERVER_PORT_2="${3:-}"
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
CLIENTE_DIR="${CLIENTE_DIR:-/var/www/gimnasio-cliente}"

if ! command -v nginx &> /dev/null; then
    echo -e "${RED}Nginx no está instalado.${NC} Instálelo con: sudo apt-get install nginx  (o brew install nginx)"
    exit 1
fi

if [ -d /etc/nginx/conf.d ]; then
    CONF_DIR=/etc/nginx/conf.d
elif [ -d /opt/homebrew/etc/nginx/servers ]; then
    CONF_DIR=/opt/homebrew/etc/nginx/servers
elif [ -d /usr/local/etc/nginx/servers ]; then
    CONF_DIR=/usr/local/etc/nginx/servers
else
    echo -e "${RED}No se encontró la carpeta de configuración de Nginx${NC}"; exit 1
fi
SUDO=""; [ -w "$CONF_DIR" ] || SUDO="sudo"

echo -e "${YELLOW}[1/3] Copiando solo los archivos estáticos (CSS/JS) a $CLIENTE_DIR/assets...${NC}"
$SUDO mkdir -p "$CLIENTE_DIR"
$SUDO rm -rf "$CLIENTE_DIR/assets"
$SUDO cp -r "$SCRIPT_DIR/public/assets" "$CLIENTE_DIR/assets"

echo -e "${YELLOW}[2/3] Escribiendo la configuración de Nginx (proxy inverso hacia $SERVER_IP)...${NC}"
REPLICA_2=""
if [ -n "$SERVER_PORT_2" ]; then
    REPLICA_2="    server $SERVER_IP:$SERVER_PORT_2 max_fails=2 fail_timeout=10s;"
fi
$SUDO tee "$CONF_DIR/gimnasio-cliente.conf" > /dev/null << NGINX_EOF
# NODO CLIENTE (generado por deploy-cliente.sh): estáticos + proxy inverso al SERVIDOR
log_format gimnasio '\$remote_addr [\$time_local] "\$request" \$status req=\$request_id '
                    'servidor=\$upstream_addr t=\$upstream_response_time';

upstream servidores {
    server $SERVER_IP:$SERVER_PORT max_fails=2 fail_timeout=10s;
$REPLICA_2
}

server {
    listen 8080;
    access_log /var/log/nginx/gimnasio-cliente.log gimnasio;

    location /assets/ {
        root $CLIENTE_DIR;
        add_header X-Request-ID \$request_id always;
    }

    location / {
        proxy_pass http://servidores;
        proxy_set_header Host \$http_host;
        proxy_set_header X-Request-ID \$request_id;
        proxy_set_header X-Real-IP \$remote_addr;
        proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;
        proxy_next_upstream error timeout http_502 http_503;
    }
}
NGINX_EOF

echo -e "${YELLOW}[3/3] Verificando y recargando Nginx...${NC}"
$SUDO nginx -t
$SUDO nginx -s reload 2>/dev/null || $SUDO nginx

echo -e "${GREEN}✅ NODO CLIENTE listo.${NC} Abra http://localhost:8080 en el navegador de este equipo."
echo -e "   Log con el ID de cada petición: /var/log/nginx/gimnasio-cliente.log"
