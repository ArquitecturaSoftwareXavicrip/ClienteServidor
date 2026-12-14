#!/bin/bash

# Script de inicialización local de PostgreSQL (idempotente con ON_ERROR_STOP=1)

set -euo pipefail

GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
BLUE='\033[0;34m'
NC='\033[0m'

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

if [ -f "$SCRIPT_DIR/.env" ]; then
    set -a
    # shellcheck disable=SC1091
    source "$SCRIPT_DIR/.env"
    set +a
fi

DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-5432}"
DB_NAME="${DB_NAME:-gimnasio_db}"
DB_USER="${DB_USER:-postgres}"

echo -e "${BLUE}========================================${NC}"
echo -e "${BLUE}  Configuración de Base de Datos${NC}"
echo -e "${BLUE}========================================${NC}"

if ! command -v psql >/dev/null 2>&1; then
    echo -e "${RED}Error: psql no está instalado.${NC}"
    exit 1
fi

if ! pg_isready -h "$DB_HOST" -p "$DB_PORT" >/dev/null 2>&1; then
    echo -e "${RED}Error: PostgreSQL no responde en ${DB_HOST}:${DB_PORT}.${NC}"
    exit 1
fi

export PGHOST="$DB_HOST"
export PGPORT="$DB_PORT"
export PGUSER="$DB_USER"
if [ -n "${DB_PASS:-}" ]; then
    export PGPASSWORD="$DB_PASS"
fi

if ! psql -d postgres -tAc "SELECT 1 FROM pg_database WHERE datname = '${DB_NAME}'" | grep -q 1; then
    echo -e "${YELLOW}Creando base de datos '${DB_NAME}'...${NC}"
    psql -d postgres -v ON_ERROR_STOP=1 -c "CREATE DATABASE \"${DB_NAME}\";"
fi

echo -e "${YELLOW}Ejecutando database/schema.sql (con ON_ERROR_STOP=1)...${NC}"
psql -d "$DB_NAME" -v ON_ERROR_STOP=1 -f "$SCRIPT_DIR/database/schema.sql"

echo -e "${GREEN}Base de datos '${DB_NAME}' configurada correctamente.${NC}"
echo ""
echo "Siguiente paso: inicializar el primer administrador (sin hardcodear contraseñas):"
echo "  INITIAL_ADMIN_EMAIL=admin@gimnasio.local INITIAL_ADMIN_PASSWORD='<TuClaveSegura1>' php database/seed_users.php"
