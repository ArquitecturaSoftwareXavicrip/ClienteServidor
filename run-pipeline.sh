#!/bin/bash

# Script local de verificación DevSecOps (sin falsos positivos ni silenciamiento de errores)

set -u

GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
BLUE='\033[0;34m'
NC='\033[0m'

PASSED=0
FAILED=0
SKIPPED=0

echo -e "${BLUE}========================================${NC}"
echo -e "${BLUE}  Pipeline DevSecOps - Verificación Local${NC}"
echo -e "${BLUE}========================================${NC}"
echo ""

# 1. Estructura obligatoria
echo -e "${YELLOW}[1/7] Verificando estructura del proyecto...${NC}"
STRUCT_ERR=0
for d in config models controllers views public database tests; do
    [ -d "$d" ] || { echo -e "${RED}  Falta directorio: $d${NC}"; STRUCT_ERR=$((STRUCT_ERR + 1)); }
done
for f in public/index.php database/schema.sql .env.example phpunit.xml phpstan.neon .phpcs.xml; do
    [ -f "$f" ] || { echo -e "${RED}  Falta archivo: $f${NC}"; STRUCT_ERR=$((STRUCT_ERR + 1)); }
done
if [ "$STRUCT_ERR" -eq 0 ]; then
    echo -e "${GREEN}  OK: Estructura completa${NC}"
    PASSED=$((PASSED + 1))
else
    FAILED=$((FAILED + 1))
fi

# 2. Sintaxis PHP
echo -e "${YELLOW}[2/7] Verificando sintaxis PHP...${NC}"
if command -v php >/dev/null 2>&1; then
    SYNTAX_ERR=0
    while IFS= read -r -d '' file; do
        if ! php -l "$file" >/dev/null 2>&1; then
            echo -e "${RED}  Error de sintaxis en: $file${NC}"
            php -l "$file"
            SYNTAX_ERR=$((SYNTAX_ERR + 1))
        fi
    done < <(find . -name "*.php" -not -path "./vendor/*" -print0)
    if [ "$SYNTAX_ERR" -eq 0 ]; then
        echo -e "${GREEN}  OK: Todos los archivos PHP tienen sintaxis válida${NC}"
        PASSED=$((PASSED + 1))
    else
        FAILED=$((FAILED + 1))
    fi
else
    echo -e "${YELLOW}  OMITIDO: php no está instalado en este entorno${NC}"
    SKIPPED=$((SKIPPED + 1))
fi

# 3. Reglas SAST básicas (sin falsos positivos)
echo -e "${YELLOW}[3/7] Ejecutando verificaciones SAST de código...${NC}"
SAST_ERR=0
if grep -rnE -- '\b(eval|exec|system|shell_exec|passthru|proc_open|popen)\s*\(' \
    config/ models/ controllers/ public/ views/ >/dev/null 2>&1; then
    echo -e "${RED}  ERROR: Se detectaron funciones peligrosas${NC}"
    SAST_ERR=$((SAST_ERR + 1))
fi
if grep -rnE -- '->query\s*\(.*\$|->prepare\s*\(.*\.\s*\$|->prepare\s*\("[^"]*\$' \
    models/ controllers/ >/dev/null 2>&1; then
    echo -e "${RED}  ERROR: Posible concatenación/interpolación insegura en SQL${NC}"
    SAST_ERR=$((SAST_ERR + 1))
fi
if grep -rnE -- 'echo\s+.*\$_(GET|POST|REQUEST|SERVER|COOKIE)' views/ public/ 2>/dev/null \
    | grep -vE 'Security::e\(|htmlspecialchars\(' >/dev/null 2>&1; then
    echo -e "${RED}  ERROR: Salida directa de superglobal sin escapar${NC}"
    SAST_ERR=$((SAST_ERR + 1))
fi
if grep -rniE -- '(db_pass|password|secret|api_key|token)\s*=\s*["'\''][^"'\'']+["'\'']' config/ 2>/dev/null \
    | grep -vE 'Env::get|getBool|SESSION_NAME|GYMSESSID|csrf_token|^\s*(//|\*|#)' >/dev/null 2>&1; then
    echo -e "${RED}  ERROR: Posibles credenciales hardcodeadas en config/${NC}"
    SAST_ERR=$((SAST_ERR + 1))
fi
if [ "$SAST_ERR" -eq 0 ]; then
    echo -e "${GREEN}  OK: Controles SAST aprobados${NC}"
    PASSED=$((PASSED + 1))
else
    FAILED=$((FAILED + 1))
fi

# 4. PHP_CodeSniffer (PSR-12)
echo -e "${YELLOW}[4/7] Ejecutando PHP_CodeSniffer (PSR-12)...${NC}"
if [ -x "./vendor/bin/phpcs" ]; then
    if ./vendor/bin/phpcs; then
        echo -e "${GREEN}  OK: PSR-12 aprobado${NC}"
        PASSED=$((PASSED + 1))
    else
        FAILED=$((FAILED + 1))
    fi
else
    echo -e "${YELLOW}  OMITIDO: ./vendor/bin/phpcs no disponible (ejecuta composer install)${NC}"
    SKIPPED=$((SKIPPED + 1))
fi

# 5. PHPStan nivel 5
echo -e "${YELLOW}[5/7] Ejecutando PHPStan nivel 5...${NC}"
if [ -x "./vendor/bin/phpstan" ]; then
    if ./vendor/bin/phpstan analyse --memory-limit=1G; then
        echo -e "${GREEN}  OK: PHPStan nivel 5 aprobado${NC}"
        PASSED=$((PASSED + 1))
    else
        FAILED=$((FAILED + 1))
    fi
else
    echo -e "${YELLOW}  OMITIDO: ./vendor/bin/phpstan no disponible (ejecuta composer install)${NC}"
    SKIPPED=$((SKIPPED + 1))
fi

# 6. PHPUnit
echo -e "${YELLOW}[6/7] Ejecutando PHPUnit...${NC}"
if [ -x "./vendor/bin/phpunit" ]; then
    if ./vendor/bin/phpunit --testdox; then
        echo -e "${GREEN}  OK: PHPUnit aprobado${NC}"
        PASSED=$((PASSED + 1))
    else
        FAILED=$((FAILED + 1))
    fi
else
    echo -e "${YELLOW}  OMITIDO: ./vendor/bin/phpunit no disponible (ejecuta composer install)${NC}"
    SKIPPED=$((SKIPPED + 1))
fi

# 7. Validación de scripts bash
echo -e "${YELLOW}[7/7] Verificando sintaxis de scripts shell...${NC}"
SH_ERR=0
for s in deploy-cliente.sh deploy-servidor.sh run.sh setup-db.sh run-pipeline.sh; do
    if [ -f "$s" ]; then
        if ! bash -n "$s"; then
            echo -e "${RED}  Error de sintaxis en: $s${NC}"
            SH_ERR=$((SH_ERR + 1))
        fi
    fi
done
if [ "$SH_ERR" -eq 0 ]; then
    echo -e "${GREEN}  OK: Scripts shell con sintaxis válida${NC}"
    PASSED=$((PASSED + 1))
else
    FAILED=$((FAILED + 1))
fi

echo ""
echo -e "${BLUE}========================================${NC}"
echo -e "${GREEN}Aprobadas: $PASSED${NC} | ${RED}Fallidas: $FAILED${NC} | ${YELLOW}Omitidas (herramienta ausente): $SKIPPED${NC}"
echo -e "${BLUE}========================================${NC}"

if [ "$FAILED" -ne 0 ]; then
    exit 1
fi
exit 0
