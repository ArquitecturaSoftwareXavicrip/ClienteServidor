# CS-002 – Contrato y protocolo HTTP (incluye correlación ADR-09)

**Estado:** Aceptado · **Catálogo:** ADR-02 · ADR-04 · ADR-09

## Decisión
- Un solo protocolo: HTTP con formularios HTML. **GET solo lee; POST cambia** y exige token CSRF.
- Rutas `/index.php?controller=X&action=Y`, documentadas en `README.md` (sección "Contrato HTTP").
- Códigos: 200, 302 (POST-Redirect-GET), 403 (sin permiso o sin CSRF), 404 (ruta inexistente),
  500/503 (error del SERVIDOR o de la base) con mensaje genérico.
- Sin REST, gRPC, GraphQL ni WebSocket; sin cabeceras CORS.
- **Correlación (ADR-09):** cada petición tiene un `X-Request-ID`. Lo genera Nginx (`$request_id`), viaja
  al SERVIDOR, PHP lo devuelve en la respuesta y lo escribe en cada línea de error, y Apache lo registra.

## Cumplimiento en el código
- `controllers/SecureController.php::requireValidPost()`; todos los controladores heredan de él
  (incluidos Miembros, Clases y Pagos). Borrar es un formulario POST, nunca un enlace GET.
- `public/index.php`: `AppLog::fail(404|403|500, ...)`.
- `config/AppLog.php`: `requestId()`, `write()`, `fail()`.
- Nginx: `proxy_set_header X-Request-ID $request_id;` y `log_format ... req=$request_id`.
- Apache (`docker/Dockerfile`): `LogFormat "... req=%{X-Request-ID}o"`.
