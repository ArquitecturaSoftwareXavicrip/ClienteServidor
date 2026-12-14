# Despliegue en dos nodos: arquitectura Cliente-Servidor

> La forma recomendada y probada es con Docker: **[GUIA_DOS_EQUIPOS.md](GUIA_DOS_EQUIPOS.md)**.
> Este documento resume la arquitectura y la alternativa sin Docker. Las decisiones están en
> [docs/adr](docs/adr/README.md).

## Arquitectura

```
 Navegador ──HTTP──▶ NODO CLIENTE (Nginx) ──HTTP──▶ NODO SERVIDOR (Apache + PHP, 2 réplicas) ──▶ PostgreSQL
 (solo pinta HTML)   estáticos CSS/JS               controladores, reglas, HTML               red interna,
                     proxy inverso                  sin estado (token firmado)                solo el SERVIDOR
                     X-Request-ID por petición      registra el mismo X-Request-ID
```

| Nodo | Qué tiene | Qué NO tiene |
|---|---|---|
| CLIENTE | Nginx, `public/assets` (CSS/JS) | PHP, lógica, base de datos, páginas propias |
| SERVIDOR | Apache + PHP (`config`, `models`, `controllers`, `views`, `public`), PostgreSQL | Archivos de sesión (es sin estado) |

- **Cliente delgado (CS-001):** todo el HTML lo genera el SERVIDOR. El CLIENTE no tiene un `index.html`
  propio ni JavaScript que pida datos: reenvía cada petición tal cual (proxy inverso).
- **Un solo contrato (CS-002):** HTTP con formularios HTML: GET para leer, POST + CSRF para cambiar.
  No hay API REST ni CORS, porque el navegador solo habla con el CLIENTE (mismo origen).
  Las rutas están en [README.md](README.md#contrato-http-cs-002).
- **Sin estado y replicable (CS-004):** el usuario viaja en un token firmado; cualquier réplica atiende.
- **Validación (CS-005):** el SERVIDOR decide (montos, permisos, reglas); la base refuerza con restricciones.
- **Correlación (ADR-09):** el mismo `X-Request-ID` aparece en el log de Nginx, en el de Apache y en los errores de PHP.

## Alternativa sin Docker

### NODO SERVIDOR (Linux)

1. Instalar Apache o Nginx con PHP 8.1+ (`pdo_pgsql`) y PostgreSQL 14+.
2. Copiar el proyecto y ejecutar `./deploy-servidor.sh IP_DEL_CLIENTE` (configura el sitio sin CORS).
3. Crear la base y cargar el esquema:
   ```bash
   sudo -u postgres createuser -P gimnasio
   sudo -u postgres createdb -O gimnasio gimnasio_db
   psql -h localhost -U gimnasio -d gimnasio_db -f database/schema.sql
   psql -h localhost -U gimnasio -d gimnasio_db -f database/exercises_seed.sql
   ```
4. Variables de entorno del sitio PHP: `DB_HOST=localhost`, `DB_NAME=gimnasio_db`, `DB_USER=gimnasio`,
   `DB_PASS=...` y, opcional, `APP_KEY` (32+ caracteres; si falta, se genera y se guarda en la base).
5. **PostgreSQL solo local (T2):** dejar `listen_addresses = 'localhost'` en `postgresql.conf`.
   Solo el SERVIDOR se conecta a la base; nunca abrir el puerto 5432 a la red.
6. **Firewall (T5):** permitir el puerto de la aplicación SOLO desde la IP del nodo CLIENTE, para que
   ningún navegador pueda saltarse al CLIENTE.
7. Log de Apache con el ID de petición:
   `LogFormat "%h cliente=%{X-Real-IP}i %t \"%r\" %>s %b req=%{X-Request-ID}o" gimnasio`.

### NODO CLIENTE (Linux / macOS)

```bash
./deploy-cliente.sh IP_DEL_SERVIDOR 80          # una réplica
./deploy-cliente.sh IP_DEL_SERVIDOR 8000 8001   # dos réplicas
```

El script solo copia `public/assets` y escribe la configuración de Nginx (proxy inverso con
`upstream`, `X-Request-ID` y log con la réplica que respondió). Luego se abre `http://localhost:8080`.

### Windows

Usar Docker Desktop y [GUIA_DOS_EQUIPOS.md](GUIA_DOS_EQUIPOS.md).

## Verificación

1. En el CLIENTE, abrir `http://localhost:8080`: pide iniciar sesión (usuario inicial `admin` / `Admin2026!`).
2. `curl -I http://localhost:8080/health.php` devuelve `X-Request-ID` y `X-Servidor` (la réplica que respondió).
3. Ese mismo ID aparece en el log del CLIENTE (`req=...`) y en el del SERVIDOR (`req=...`).
4. Desde otro equipo que no sea el CLIENTE, el puerto del SERVIDOR no responde (firewall).
