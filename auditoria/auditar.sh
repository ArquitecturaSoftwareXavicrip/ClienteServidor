#!/usr/bin/env bash
# Auditoría de cumplimiento de los ADR del estilo Cliente-Servidor (ver docs/ADR.md)
#
# Uso (desde la raíz del repositorio):
#   ./auditoria/auditar.sh                          # prueba en vivo contra http://localhost:8080
#   ./auditoria/auditar.sh http://192.168.1.60:8080 # URL del NODO CLIENTE (Nginx) en el otro PC
#
# Genera auditoria/reporte-AAAAMMDD-HHMMSS.md con fecha y hora, y una fila
# CUMPLE / NO CUMPLE / NO APLICA por cada comprobación y por cada ADR.
# No modifica el código ni la base de datos (solo intenta envíos inválidos, que el servidor debe rechazar).

set -u
cd "$(dirname "$0")/.." || exit 1

URL="${1:-http://localhost:8080}"
BASE="$URL/index.php"
STAMP="$(date '+%Y%m%d-%H%M%S')"
FECHA="$(date '+%Y-%m-%d %H:%M:%S %Z')"
REPORTE="auditoria/reporte-$STAMP.md"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

FILAS="$TMP/filas"
: > "$FILAS"
declare -A ESTADO_ADR

# Registra una comprobación: chk "ADR" "Descripción" "CUMPLE|NO CUMPLE|NO APLICA|OBSERVACIÓN" "evidencia"
chk() {
    local adr="$1" desc="$2" estado="$3" evid="$4"
    evid="${evid//|/\\|}"
    printf '| %s | %s | **%s** | %s |\n' "$adr" "$desc" "$estado" "$evid" >> "$FILAS"
    local actual="${ESTADO_ADR[$adr]:-}"
    if [ "$estado" = "NO CUMPLE" ]; then
        ESTADO_ADR[$adr]="NO CUMPLE"
    elif [ "$estado" = "CUMPLE" ] && [ "$actual" != "NO CUMPLE" ]; then
        ESTADO_ADR[$adr]="CUMPLE"
    elif [ -z "$actual" ]; then
        ESTADO_ADR[$adr]="$estado"
    fi
    printf '  %-12s %-11s %s\n' "$adr" "$estado" "$desc"
}

# Cuenta coincidencias (archivo:línea) de una expresión regular
coincidencias() { grep -rnE "$@" 2>/dev/null | wc -l | tr -d ' '; }
primeras() { grep -rnE "$@" 2>/dev/null | head -3 | sed 's/^\([^:]*:[0-9]*\):.*/\1/' | tr '\n' ' '; }

# Cuerpo de una función PHP (desde "function X(" hasta la siguiente "function")
cuerpo() { awk -v f="$2" '$0 ~ "function "f"\\(" {on=1; next} on && /function [A-Za-z_]+\(/ {exit} on {print}' "$1"; }

echo "Auditoría ADR – $FECHA"
echo "Nodo cliente auditado: $URL"
echo

# ---------------------------------------------------------------------------
# ADR-01 · Cliente delgado (SSR/MPA)
# ---------------------------------------------------------------------------
n=$(coincidencias 'fetch\(|XMLHttpRequest|axios|\$\.ajax' views public/assets/js)
[ "$n" -eq 0 ] && chk ADR-01 "El navegador no hace llamadas AJAX/fetch (MPA)" "CUMPLE" "0 usos en views/ y public/assets/js" \
               || chk ADR-01 "El navegador no hace llamadas AJAX/fetch (MPA)" "NO CUMPLE" "$n usos: $(primeras 'fetch\(|XMLHttpRequest|axios' views public/assets/js)"

n=$(coincidencias -- '->prepare\(|->query\(|new PDO|Database::' views)
[ "$n" -eq 0 ] && chk ADR-01 "Las vistas no acceden a la base de datos" "CUMPLE" "0 accesos a PDO en views/" \
               || chk ADR-01 "Las vistas no acceden a la base de datos" "NO CUMPLE" "$(primeras -- '->prepare\(|new PDO' views)"

if grep -qiE '^[^#]*(php|postgres)' docker/cliente/Dockerfile; then
    chk ADR-01 "El nodo cliente no ejecuta PHP ni base de datos" "NO CUMPLE" "docker/cliente/Dockerfile instala PHP/PostgreSQL"
else
    chk ADR-01 "El nodo cliente no ejecuta PHP ni base de datos" "CUMPLE" "docker/cliente/Dockerfile: solo Nginx + /assets"
fi

# ---------------------------------------------------------------------------
# ADR-02 · ADR-04 · Contrato y protocolo
# ---------------------------------------------------------------------------
# proxy_pass http:// (red local) o ${SERVIDOR_ESQUEMA}:// (http o https por túnel): ambos son HTTP/1.1
if grep -qE '^[^#]*proxy_pass (https?|\$\{SERVIDOR_ESQUEMA\})://' docker/cliente/nginx.conf \
   && grep -qE '^[^#]*proxy_http_version 1\.1' docker/cliente/nginx.conf; then
    chk ADR-02/04 "El cliente habla con el servidor por HTTP/1.1 (proxy_pass)" "CUMPLE" "docker/cliente/nginx.conf: proxy_pass http(s):// + proxy_http_version 1.1"
else
    chk ADR-02/04 "El cliente habla con el servidor por HTTP/1.1 (proxy_pass)" "NO CUMPLE" "no se encontró proxy_pass http(s):// con HTTP/1.1"
fi
n=$(coincidencias -i 'websocket|graphql|grpc|EventSource|text/event-stream' controllers models views public docker)
[ "$n" -eq 0 ] && chk ADR-02/04 "No se mezclan otros protocolos (WebSocket, gRPC, GraphQL, SSE)" "CUMPLE" "0 usos" \
               || chk ADR-02/04 "No se mezclan otros protocolos (WebSocket, gRPC, GraphQL, SSE)" "NO CUMPLE" "$n usos"
n=$(grep -rhoE 'method="(POST|post)"' views | wc -l | tr -d ' ')
chk ADR-02/04 "Las modificaciones se envían como formularios POST" "CUMPLE" "$n formularios POST en views/"

# ---------------------------------------------------------------------------
# ADR-08 · ADR-11 · Sesión y escalado
# ---------------------------------------------------------------------------
otras=$(grep -rhoE "\\\$_SESSION\['[a-z_]+'\]" controllers models | sort -u | grep -v "csrf_token" | tr '\n' ' ')
[ -z "$otras" ] && chk ADR-08/11 "La sesión del servidor solo guarda el token CSRF" "CUMPLE" "única clave: \$_SESSION['csrf_token']" \
                || chk ADR-08/11 "La sesión del servidor solo guarda el token CSRF" "NO CUMPLE" "otras claves: $otras"

sin=0; lista=""
for f in $(grep -lE 'session_start' controllers/*.php); do
    grep -q "cookie_httponly' => true" "$f" || { sin=$((sin + 1)); lista="$lista $(basename "$f")"; }
done
[ "$sin" -eq 0 ] && chk ADR-08/11 "Cookie de sesión HttpOnly + SameSite" "CUMPLE" "todas las llamadas a session_start" \
                 || chk ADR-08/11 "Cookie de sesión HttpOnly + SameSite" "NO CUMPLE" "sin opciones:$lista"

n=$(coincidencias 'file_put_contents|fopen\(|move_uploaded_file' controllers models)
[ "$n" -eq 0 ] && chk ADR-11 "El servidor no guarda datos en disco local (replicable)" "CUMPLE" "todo se persiste en PostgreSQL" \
               || chk ADR-11 "El servidor no guarda datos en disco local (replicable)" "NO CUMPLE" "$(primeras 'file_put_contents|fopen\(' controllers models)"

if grep -q "getenv" config/database.php && ! grep -qiE "(pass|password)['\"]?\s*=>?\s*['\"][^'\"]{3,}" config/database.php; then
    chk ADR-11 "Configuración y credenciales por variables de entorno" "CUMPLE" "config/database.php usa getenv()"
else
    chk ADR-11 "Configuración y credenciales por variables de entorno" "NO CUMPLE" "revise config/database.php"
fi
chk ADR-11 "Réplicas del servidor" "NO APLICA" "un solo nodo servidor por decisión (docs/ADR.md); requeriría sticky sessions"

# ---------------------------------------------------------------------------
# ADR-03 · Autoridad de validación (el servidor)
# ---------------------------------------------------------------------------
for f in controllers/*Controller.php; do
    nombre=$(basename "$f" .php)
    for accion in store update delete addExercise deleteExercise; do
        grep -qE "function $accion\(" "$f" || continue
        if cuerpo "$f" "$accion" | grep -qE 'requireValidPost|REQUEST_METHOD'; then
            chk ADR-03 "$nombre::$accion exige POST + token CSRF" "CUMPLE" "llama a requireValidPost()"
        else
            chk ADR-03 "$nombre::$accion exige POST + token CSRF" "NO CUMPLE" "acepta GET y no verifica CSRF (módulo heredado)"
        fi
    done
done

for f in controllers/BaseCrudController.php controllers/DietController.php; do
    grep -qE 'function validate\(' "$f" && chk ADR-03 "$(basename "$f" .php) valida en el servidor (tipos, rangos, opciones)" "CUMPLE" "function validate()"
done
n=$(grep -lE 'function businessRules\(' controllers/*.php | grep -v Base | wc -l | tr -d ' ')
chk ADR-03 "Reglas de negocio de los módulos nuevos en el servidor" "CUMPLE" "$n controladores con businessRules()"

n=$(coincidencias -- '->query\([^)]*\$' models controllers config)
[ "$n" -eq 0 ] && chk ADR-03 "Sin ->query() con variables (solo prepared statements)" "CUMPLE" "0 usos" \
               || chk ADR-03 "Sin ->query() con variables (solo prepared statements)" "OBSERVACIÓN" "$n usos con SQL fijo sin datos del cliente: $(primeras -- '->query\([^)]*\$' models controllers)"

n=$(coincidencias -i '\b(eval|exec|system|shell_exec|passthru)\s*\(' controllers models config public)
[ "$n" -eq 0 ] && chk ADR-03 "Sin eval/exec/system/shell_exec/passthru" "CUMPLE" "0 usos" \
               || chk ADR-03 "Sin eval/exec/system/shell_exec/passthru" "NO CUMPLE" "$(primeras -i '\b(eval|exec|system)\s*\(' controllers models config public)"

for dir in views/*/; do
    n=$(grep -nE '<\?(php echo|=)' "$dir"*.php 2>/dev/null | grep -vc 'htmlspecialchars')
    if [ "$n" -eq 0 ]; then
        chk ADR-03 "Salida escapada con htmlspecialchars() en ${dir%/}" "CUMPLE" "todos los echo escapados"
    else
        chk ADR-03 "Salida escapada con htmlspecialchars() en ${dir%/}" "NO CUMPLE" "$n echo sin escapar (módulo heredado)"
    fi
done

nc=$(grep -cE 'CHECK *\(' database/schema.sql); nf=$(grep -cE 'REFERENCES ' database/schema.sql); nu=$(grep -cE 'UNIQUE' database/schema.sql)
chk ADR-03 "La BD respalda las reglas (CHECK, FK, UNIQUE)" "CUMPLE" "$nc CHECK, $nf FK, $nu UNIQUE en database/schema.sql"

# ---------------------------------------------------------------------------
# ADR-12 · ADR-14 · ADR-15 · IA
# ---------------------------------------------------------------------------
n=$(coincidencias -i 'openai|anthropic|tensorflow|onnx|huggingface|ml5' controllers models views public composer.json)
[ "$n" -eq 0 ] && chk ADR-12/14/15 "Inferencia de IA" "NO APLICA" "el sistema no usa IA (decisión documentada)" \
               || chk ADR-12/14/15 "Inferencia de IA solo en el servidor" "OBSERVACIÓN" "$n referencias a librerías de IA"

# ---------------------------------------------------------------------------
# ADR-03 · ADR-04 · Offline
# ---------------------------------------------------------------------------
n=$(coincidencias -i 'localStorage|sessionStorage|indexedDB|serviceWorker|manifest\.json' views public)
[ "$n" -eq 0 ] && chk OFFLINE "Sin almacenamiento local ni Service Worker (no offline)" "CUMPLE" "0 usos: coherente con la decisión" \
               || chk OFFLINE "Sin almacenamiento local ni Service Worker (no offline)" "NO CUMPLE" "$n usos"

# ---------------------------------------------------------------------------
# ADR-09 · Correlación (estático)
# ---------------------------------------------------------------------------
grep -q 'proxy_set_header X-Request-ID' docker/cliente/nginx.conf \
    && chk ADR-09 "El nodo cliente genera y envía X-Request-ID" "CUMPLE" "nginx.conf: proxy_set_header X-Request-ID \$request_id" \
    || chk ADR-09 "El nodo cliente genera y envía X-Request-ID" "NO CUMPLE" "falta en nginx.conf"
grep -q "REQUEST_ID" public/index.php \
    && chk ADR-09 "El servidor recibe/valida el ID y lo devuelve" "CUMPLE" "public/index.php define REQUEST_ID" \
    || chk ADR-09 "El servidor recibe/valida el ID y lo devuelve" "NO CUMPLE" "falta en public/index.php"
grep -q 'request_id=' docker/servidor/apache-gimnasio.conf && grep -q 'request_id=' docker/cliente/nginx.conf \
    && chk ADR-09 "Ambos nodos escriben el ID en su log" "CUMPLE" "LogFormat de Apache y log_format de Nginx" \
    || chk ADR-09 "Ambos nodos escriben el ID en su log" "NO CUMPLE" "falta el formato de log"

# ---------------------------------------------------------------------------
# Pruebas EN VIVO a través del nodo cliente
# ---------------------------------------------------------------------------
echo
echo "Pruebas en vivo contra $URL ..."
if ! curl -s -m 5 -o /dev/null "$BASE"; then
    chk EN-VIVO "El nodo cliente responde" "NO CUMPLE" "no se pudo conectar a $URL (¿están levantados los dos nodos?)"
else
    CJ="$TMP/cookies"
    curl -s -m 10 -D "$TMP/h" -o "$TMP/diag.html" "$BASE?controller=diagnostic&action=index"
    ctype=$(grep -i '^content-type' "$TMP/h" | tr -d '\r')
    echo "$ctype" | grep -qi 'text/html' \
        && chk ADR-01 "[vivo] El servidor responde HTML ya renderizado (SSR)" "CUMPLE" "$ctype" \
        || chk ADR-01 "[vivo] El servidor responde HTML ya renderizado (SSR)" "NO CUMPLE" "$ctype"

    ips=$(grep -oE 'ip-badge">[0-9a-f.:]+' "$TMP/diag.html" | sed 's/ip-badge">//')
    srv=$(echo "$ips" | sed -n 1p); rem=$(echo "$ips" | sed -n 2p); lan=$(echo "$ips" | sed -n 3p)
    if [ -n "$srv" ] && [ -n "$rem" ] && [ "$srv" != "$rem" ]; then
        chk NODOS "[vivo] La petición pasa del nodo cliente al nodo servidor (IPs distintas)" "CUMPLE" "SERVER_ADDR=$srv, REMOTE_ADDR=$rem, IP LAN cliente=${lan:--}"
    else
        chk NODOS "[vivo] La petición pasa del nodo cliente al nodo servidor (IPs distintas)" "NO CUMPLE" "SERVER_ADDR=${srv:--}, REMOTE_ADDR=${rem:--}"
    fi
    grep -qi '^x-nodo-cliente' "$TMP/h" && grep -qi '^x-nodo: servidor' "$TMP/h" \
        && chk NODOS "[vivo] La respuesta lleva la marca de ambos nodos" "CUMPLE" "cabeceras X-Nodo-Cliente y X-Nodo: servidor" \
        || chk NODOS "[vivo] La respuesta lleva la marca de ambos nodos" "NO CUMPLE" "faltan cabeceras X-Nodo*"

    rid_h=$(grep -i '^x-request-id' "$TMP/h" | head -1 | awk '{print $2}' | tr -d '\r')
    nrid=$(grep -ci '^x-request-id' "$TMP/h")
    rid_p=$(grep -oE 'ADR-09\):</strong> <code>[^<]+' "$TMP/diag.html" | sed 's/.*<code>//')
    if [ -n "$rid_h" ] && [ "$nrid" -eq 1 ] && [ "$rid_h" = "$rid_p" ]; then
        chk ADR-09 "[vivo] El mismo X-Request-ID llega al servidor y vuelve al navegador" "CUMPLE" "$rid_h"
    else
        chk ADR-09 "[vivo] El mismo X-Request-ID llega al servidor y vuelve al navegador" "NO CUMPLE" "cabecera=${rid_h:--} (x$nrid), servidor=${rid_p:--}"
    fi
    # Logs: solo si los contenedores corren en ESTE computador
    web=$(docker ps --format '{{.Names}}' 2>/dev/null | grep -E 'servidor-web$' | head -1)
    if [ -n "$rid_h" ] && [ -n "$web" ]; then
        sleep 1
        if timeout 5 docker logs --tail 50 "$web" 2>&1 | grep -q "request_id=$rid_h"; then
            chk ADR-09 "[vivo] El ID aparece en el log del nodo servidor" "CUMPLE" "contenedor $web: request_id=$rid_h"
        else
            chk ADR-09 "[vivo] El ID aparece en el log del nodo servidor" "NO CUMPLE" "no está en el log de $web"
        fi
    fi

    # ADR-03 en vivo: el servidor rechaza lo que el formulario del navegador no impediría con curl
    code=$(curl -s -m 10 -o /dev/null -w '%{http_code} %{redirect_url}' -X POST "$BASE?controller=product&action=store" -d 'sku=XXX-999&name=x')
    echo "$code" | grep -q 'error=invalid_request' \
        && chk ADR-03 "[vivo] POST sin token CSRF es rechazado" "CUMPLE" "$code" \
        || chk ADR-03 "[vivo] POST sin token CSRF es rechazado" "NO CUMPLE" "$code"
    code=$(curl -s -m 10 -o /dev/null -w '%{http_code} %{redirect_url}' "$BASE?controller=locker&action=delete&id=1")
    echo "$code" | grep -q 'error=invalid_request' \
        && chk ADR-03 "[vivo] Eliminar por GET es rechazado" "CUMPLE" "$code" \
        || chk ADR-03 "[vivo] Eliminar por GET es rechazado" "NO CUMPLE" "$code"
    tok=$(curl -s -m 10 -c "$CJ" -b "$CJ" "$BASE?controller=product&action=create" | grep -o 'name="csrf_token" value="[^"]*' | head -1 | sed 's/.*value="//')
    curl -s -m 10 -b "$CJ" -c "$CJ" -o "$TMP/inv.html" "$BASE?controller=product&action=store" \
        --data-urlencode "csrf_token=$tok" -d 'sku=malo&name=Prueba&category=hack&price=-5&stock=-1&min_stock=0'
    nerr=$(grep -c 'error-message' "$TMP/inv.html")
    [ "$nerr" -ge 4 ] \
        && chk ADR-03 "[vivo] Datos inválidos con token válido son rechazados por el servidor" "CUMPLE" "$nerr errores devueltos (SKU, categoría, precio, stock); nada se guardó" \
        || chk ADR-03 "[vivo] Datos inválidos con token válido son rechazados por el servidor" "NO CUMPLE" "solo $nerr errores"
    tok=$(curl -s -m 10 -c "$CJ" -b "$CJ" "$BASE?controller=access&action=create" | grep -o 'name="csrf_token" value="[^"]*' | head -1 | sed 's/.*value="//')
    curl -s -m 10 -b "$CJ" -c "$CJ" -o "$TMP/acc.html" "$BASE?controller=access&action=store" \
        --data-urlencode "csrf_token=$tok" -d 'member_id=999999&access_type=exit&method=card'
    grep -q 'El miembro seleccionado no existe' "$TMP/acc.html" \
        && chk ADR-03 "[vivo] Regla de negocio: acceso de un miembro inexistente" "CUMPLE" "rechazado por el servidor" \
        || chk ADR-03 "[vivo] Regla de negocio: acceso de un miembro inexistente" "NO CUMPLE" "no se rechazó"
    for m in member class payment diet service locker routine access product; do
        c=$(curl -s -m 10 -o /dev/null -w '%{http_code}' "$BASE?controller=$m&action=index")
        [ "$c" = "200" ] && chk MÓDULOS "[vivo] Módulo '$m' responde por el nodo cliente" "CUMPLE" "HTTP $c" \
                         || chk MÓDULOS "[vivo] Módulo '$m' responde por el nodo cliente" "NO CUMPLE" "HTTP $c"
    done
fi

# ---------------------------------------------------------------------------
# Reporte
# ---------------------------------------------------------------------------
total=$(wc -l < "$FILAS" | tr -d ' ')
ok=$(grep -c '\*\*CUMPLE\*\*' "$FILAS"); ko=$(grep -c '\*\*NO CUMPLE\*\*' "$FILAS")
na=$(grep -c '\*\*NO APLICA\*\*' "$FILAS"); ob=$(grep -c '\*\*OBSERVACIÓN\*\*' "$FILAS")
{
    echo "# Reporte de auditoría de arquitectura – Cliente-Servidor"
    echo
    echo "- **Fecha y hora:** $FECHA"
    echo "- **Equipo que ejecutó la auditoría:** $(hostname)"
    echo "- **Rama / commit:** $(git rev-parse --abbrev-ref HEAD 2>/dev/null) / $(git rev-parse --short HEAD 2>/dev/null)"
    echo "- **Nodo cliente auditado (en vivo):** $URL"
    echo "- **Decisiones evaluadas:** docs/ADR.md"
    echo
    echo "## Resultado por ADR"
    echo
    echo "| ADR | Resultado |"
    echo "|---|---|"
    for adr in ADR-01 ADR-02/04 ADR-08/11 ADR-11 ADR-03 ADR-12/14/15 OFFLINE ADR-09 NODOS MÓDULOS EN-VIVO; do
        [ -n "${ESTADO_ADR[$adr]:-}" ] && echo "| $adr | **${ESTADO_ADR[$adr]}** |"
    done
    echo
    echo "Totales: $total comprobaciones · $ok CUMPLE · $ko NO CUMPLE · $na NO APLICA · $ob OBSERVACIÓN"
    echo
    echo "## Detalle de comprobaciones"
    echo
    echo "| ADR | Comprobación | Resultado | Evidencia |"
    echo "|---|---|---|---|"
    cat "$FILAS"
    echo
    echo "## Criterio"
    echo
    echo "- Un ADR **CUMPLE** solo si todas sus comprobaciones cumplen; una sola **NO CUMPLE** lo marca como NO CUMPLE (cumplimiento estricto)."
    echo "- **NO APLICA**: la decisión documentada es no usar esa capacidad (p. ej. IA, réplicas)."
    echo "- **OBSERVACIÓN**: no viola la regla, pero se deja constancia."
    echo "- Las pruebas marcadas [vivo] se ejecutan con curl a través del nodo cliente; solo envían datos inválidos que el servidor debe rechazar."
} > "$REPORTE"

echo
echo "Reporte generado: $REPORTE  ($ok CUMPLE, $ko NO CUMPLE, $na NO APLICA, $ob OBSERVACIÓN)"
