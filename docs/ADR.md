# Decisiones de arquitectura (ADR) – Gimnasio Cliente-Servidor

Estilo arquitectónico: **Cliente-Servidor en dos nodos** (cada nodo en un computador distinto).

```
 PC 1 – NODO CLIENTE                         PC 2 – NODO SERVIDOR
 ┌──────────────────────┐   HTTP/1.1     ┌───────────────────────────────────────┐
 │ Navegador            │  (red local)   │ Apache + PHP 8.2 (MVC)                │
 │   ▼                  │ ─────────────► │   controladores: validan + reglas     │
 │ Nginx :8080          │   :8081        │   modelos: PDO prepared statements    │
 │  /assets (CSS, JS)   │ ◄───────────── │   ▼  127.0.0.1:5432                   │
 │  proxy al servidor   │   HTML         │ PostgreSQL 16 (CHECK, FK, UNIQUE)     │
 └──────────────────────┘                └───────────────────────────────────────┘
```

Cómo se levanta: `docker-compose.servidor.yml` en el PC servidor y `docker-compose.cliente.yml` en el PC cliente
(ver `docs/DOS-COMPUTADORES.md`). `docker-compose.yml` simula ambos nodos en un solo PC.

Estado: todas **Aceptadas** · Fecha: 2026-12-14 · Se verifican con `auditoria/auditar.sh`.

---

## ADR-01 · Cliente delgado (SSR / MPA)

- **Contexto:** el curso pide demostrar la separación Cliente-Servidor. El equipo domina PHP y el tiempo es corto.
- **Decisión:** **cliente delgado**. El servidor renderiza el HTML (Server-Side Rendering) y cada acción es una página
  nueva (Multi-Page Application). El nodo cliente (Nginx) solo sirve CSS/JS estáticos y reenvía las peticiones.
  El JavaScript del navegador solo mejora la experiencia (ocultar alertas, autocompletar un precio): no contiene
  reglas de negocio ni llamadas `fetch`/AJAX.
- **Consecuencias:** (+) toda la lógica está en un solo lugar y es fácil de auditar; funciona en cualquier navegador.
  (−) cada clic recarga la página; no hay interfaz "en tiempo real".
- **Alternativa descartada:** SPA (cliente grueso con React/Vue + API JSON): más trabajo y duplicaría validaciones.

## ADR-02 · ADR-04 · Contrato y protocolo: HTTP/1.1 + formularios HTML

- **Decisión:** el contrato es **HTTP/1.1 petición-respuesta**: `GET` para leer (`?controller=X&action=Y&id=N`) y
  `POST` con `application/x-www-form-urlencoded` para modificar. La respuesta es HTML o una redirección `302`
  (patrón POST-Redirect-GET). Nginx usa `proxy_pass http://SERVIDOR_IP:SERVIDOR_PUERTO`; si el servidor
  solo es accesible por un túnel (ChromeOS sin reenvío de puertos), el mismo HTTP/1.1 viaja cifrado (`https://`).
- **Consecuencias:** (+) protocolo simple, visible en DevTools, sin librerías. (−) no hay API para otros clientes
  (móvil); si se necesitara se agregaría REST/JSON como un ADR nuevo.
- **Descartados:** REST/JSON (no hay cliente grueso que lo consuma), gRPC (no corre en el navegador sin proxy),
  GraphQL (innecesario para CRUD), WebSocket/SSE (no hay requisitos de tiempo real).

## ADR-08 · ADR-11 · Estado de sesión en el servidor

- **Decisión:** se usa la **sesión PHP del servidor** solo para el **token CSRF** (`$_SESSION['csrf_token']`).
  La cookie es `HttpOnly`, `SameSite=Lax` y `use_strict_mode`. No hay login en el alcance del taller, así que no se
  usan tokens JWT (stateless).
- **Consecuencias:** (+) el token nunca sale del servidor salvo dentro del formulario; protege contra CSRF.
  (−) el servidor guarda estado: para tener varias réplicas se necesita afinidad de sesión (*sticky sessions*) o
  guardar las sesiones en un almacén compartido (Redis o la propia PostgreSQL).

## ADR-11 · Escalar y replicar el servidor

- **Decisión:** **un solo nodo servidor** (escalado vertical). PHP no guarda datos en archivos locales (todo va a
  PostgreSQL) y la configuración llega por variables de entorno (`getenv`), así que la imagen es reproducible.
- **Camino de crecimiento:** varias réplicas de `servidor-web` detrás de Nginx (`upstream` con `ip_hash` por la
  sesión CSRF), y PostgreSQL con réplica de solo lectura. No se implementa en este taller.

## ADR-03 · Autoridad de validación e integridad: el servidor

- **Decisión:** el **servidor es la única autoridad**. El navegador puede tener `required` u opciones en un `select`,
  pero el servidor vuelve a validar todo: tipos (`filter_var`), rangos, opciones permitidas, existencia de claves
  foráneas y **reglas de negocio** (p. ej. un casillero ocupado exige un miembro activo; no se registra una entrada
  si el miembro ya está dentro). La base de datos repite las reglas críticas con `CHECK`, `UNIQUE` y `FOREIGN KEY`
  como última barrera.
- **Seguridad asociada:** prepared statements con parámetros nombrados; `htmlspecialchars()` en toda salida;
  `store/update/delete` solo por `POST` con token CSRF (`hash_equals`); IDs con `FILTER_VALIDATE_INT`;
  credenciales solo por variables de entorno.
- **Consecuencias:** (+) aunque alguien envíe peticiones con `curl` sin usar el formulario, los datos no se corrompen.
  (−) los errores se ven después de enviar el formulario (una ida y vuelta al servidor).

## ADR-12 · ADR-14 · ADR-15 · Inferencia de IA

- **Decisión:** **No aplica.** El sistema no usa modelos de IA. Si se agregara (p. ej. recomendar rutinas), la
  inferencia iría en el **servidor**, para no exponer claves de API en el navegador y mantener ADR-01.

## ADR-03 · ADR-04 · Modo sin conexión y sincronización

- **Decisión:** **No se soporta modo offline.** Con cliente delgado (ADR-01) y el servidor como autoridad (ADR-03),
  el navegador no guarda datos (no hay `localStorage`, IndexedDB ni Service Worker). Sin red, Nginx responde
  `502 Bad Gateway` y no se pierde ni se duplica información.
- **Consecuencia:** el gimnasio necesita conexión con el servidor para operar (recepción, accesos).

## ADR-09 · Correlación de peticiones cliente → servidor

- **Decisión:** cada petición lleva un **ID de correlación `X-Request-ID`**.
  1. Nginx (nodo cliente) genera `$request_id` y lo envía al servidor con `proxy_set_header X-Request-ID`.
  2. PHP (`public/index.php`) lo acepta si tiene formato seguro (`[A-Za-z0-9-]{8,64}`); si no, genera uno.
  3. Ambos nodos lo escriben en su log (`request_id=...`) y se devuelve al navegador en la cabecera de respuesta.
  4. La página `?controller=diagnostic` lo muestra junto a las IPs de ambos nodos.
- **Consecuencia:** se puede seguir una misma petición en el log del PC cliente y en el log del PC servidor.
