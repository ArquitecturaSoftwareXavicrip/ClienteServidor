# Cumplimiento de los ADR después de las correcciones (14-12-2026)

Revisión punto por punto de los hallazgos de `auditoria/AUDITORIA_ADRS_CLIENTE_SERVIDOR.md`.
Los ADR del proyecto quedaron escritos en [docs/adr](adr/README.md).

| Decisión | ADR | Antes | Ahora | Evidencia |
|---|---|---|---|---|
| Cliente delgado | CS-001 / ADR-01 | 🟡 | 🟢 Cumple | `deploy-cliente.sh` ya no crea `index.html` + `client.js`: solo copia CSS/JS y configura Nginx como proxy inverso. `DESPLIEGUE_DOS_NODOS.md` sin "API REST". `main.js` sin lógica de montos. |
| Contrato y protocolo | CS-002 / ADR-02 · ADR-04 | 🟡 | 🟢 Cumple | Miembros, Clases, Pagos (e Instructores) heredan de `SecureController`: POST + CSRF en `store`, `update`, `delete`; borrar es un formulario POST. Router con 404/403/500. Sin CORS en `deploy-servidor.sh`. Contrato en `README.md`. |
| Correlación | ADR-09 | 🔴 | 🟢 Cumple | Nginx: `proxy_set_header X-Request-ID $request_id` y `log_format ... req=$request_id servidor=$upstream_addr`. PHP: `config/AppLog.php` (cabecera de respuesta y cada error). Apache: `LogFormat ... req=%{X-Request-ID}o`. El ID se ve al pie de cada página. |
| Estado de la sesión | CS-003 → CS-004 / ADR-08 | 🔴 | 🟢 Cumple | Sin `session_start()` ni `$_SESSION` en todo el proyecto (lo comprueba una prueba). Token HMAC en cookie `auth`; CSRF double-submit firmado; revocación con `token_version`. |
| Escalado del servidor | CS-004 / ADR-11 | 🔴 | 🟢 Cumple | Sin IP fija; `upstream` con `max_fails` y `proxy_next_upstream`; `HEALTHCHECK` + `/health.php`; `--scale servidor=2` en un equipo y `servidor` + `servidor-replica` en dos equipos. |
| Validación e integridad | CS-005 / ADR-03 | 🟡 | 🟢 Cumple | Monto del pago = `membership_types.price` (`models/Payment.php`). Miembros y Clases validan fecha, hora, estado, teléfono y capacidad en el SERVIDOR. Errores internos solo en el log; el CLIENTE ve mensaje genérico + código de seguimiento. |
| Inferencia de IA | CS-006 | ⚪ | ⚪ No aplica (documentado) | `docs/adr/CS-006-inferencia-ia.md`: si se agrega, en el SERVIDOR. |
| Modo sin conexión | ADR-03 · ADR-04 | ⚪ | ⚪ No se desarrolla (coherente) | Documentado en CS-006. |

## Hallazgos de despliegue

| # | Antes | Ahora |
|---|---|---|
| T1 Dos nodos en una sola máquina | 🟡 | 🟢 `docker/dos-equipos/` + `GUIA_DOS_EQUIPOS.md` (un compose por equipo). |
| T2 PostgreSQL expuesto en la guía manual | 🔴 | 🟢 `DESPLIEGUE_DOS_NODOS.md` exige `listen_addresses = 'localhost'`; en Docker la base está en red interna. |
| T3 Sin HTTPS | 🟡 | 🟡 Riesgo aceptado y documentado en `docs/adr/CS-007`; la cookie se marca `Secure` si hay HTTPS. |
| T4 Usuario fijo `xavicrip` en el código | 🟡 | 🟢 Eliminado: `DB_USER` del entorno (o el usuario del sistema en local). |
| T5 Saltarse el nodo CLIENTE | 🟡 | 🟢 Firewall solo desde la IP del CLIENTE (puertos 8000-8001) en la guía y en el script. |

## Cómo se verificó

- 55 pruebas PHPUnit (validación, permisos, tokens, monto del pago, sin sesiones ni borrados por GET) y reglas
  de la base contra PostgreSQL 16.
- Nginx real (misma plantilla que usa el equipo CLIENTE) delante de **dos réplicas PHP**: las peticiones se
  alternan entre réplicas con la misma sesión, el `X-Request-ID` del log de Nginx es el mismo que devuelve PHP,
  y al apagar una réplica todo sigue funcionando.
- Apache real (`php:8.1-apache`) con el `LogFormat` nuevo: registra `cliente=<IP real>` y `req=<ID del CLIENTE>`.
- No se pudo construir la imagen Docker completa en el entorno de prueba (sin acceso a los paquetes de Debian);
  conviene hacer `docker compose up -d --build` una vez en el equipo SERVIDOR antes de la demostración.

## Pendiente fuera del código

- Los textos de CS-001…CS-006 se redactaron a partir de la tabla del docente. Si el docente entrega los ADR
  oficiales, hay que compararlos con `docs/adr/`.
