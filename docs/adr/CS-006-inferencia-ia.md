# CS-006 – Inferencia de IA

**Estado:** Aceptado (no aplica en esta versión) · **Catálogo:** ADR-12 · ADR-14 · ADR-15

## Decisión
Esta versión no ejecuta modelos de IA. Si en el futuro se agrega (por ejemplo, sugerir rutinas o dietas),
la inferencia correrá en el **SERVIDOR**, coherente con el cliente delgado (CS-001): el navegador solo
mostrará el resultado y el SERVIDOR validará la salida del modelo como cualquier otro dato (CS-005).

## Modo sin conexión (ADR-03 · ADR-04)
No se desarrolla (ejercicio propuesto). Es coherente con el cliente delgado: no hay Service Worker ni
almacenamiento local de datos; sin red el CLIENTE no opera.
