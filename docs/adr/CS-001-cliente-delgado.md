# CS-001 – Cliente delgado (SSR/MPA)

**Estado:** Aceptado · **Catálogo:** ADR-01

## Contexto
Hay que repartir responsabilidades entre el navegador/nodo CLIENTE y el nodo SERVIDOR.

## Decisión
Cliente delgado: el SERVIDOR genera todo el HTML (PHP + vistas). El nodo CLIENTE es un Nginx que solo
entrega CSS/JS y reenvía cada petición al SERVIDOR (proxy inverso). El JavaScript del navegador solo mejora
la experiencia (ocultar alertas, marcar campos vacíos) y no contiene reglas de negocio.

## Consecuencias
- No hay `index.html` ni JavaScript que pida datos en el CLIENTE; tampoco CORS (mismo origen).
- Sin el SERVIDOR, el CLIENTE solo muestra un mensaje de error (no opera).

## Cumplimiento en el código
- `public/index.php` enruta y los controladores hacen `require` de `views/**`.
- `docker/cliente.conf`, `docker/dos-equipos/cliente/templates/default.conf.template` y `deploy-cliente.sh`:
  solo `/assets/` + `proxy_pass`.
- `public/assets/js/main.js`: sin lógica de negocio (el monto de pagos ya no se calcula en el navegador).
