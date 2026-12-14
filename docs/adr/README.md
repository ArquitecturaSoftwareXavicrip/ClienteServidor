# Registro de decisiones de arquitectura (ADR) – Estilo Cliente-Servidor

Decisiones de la batería CS-001…CS-006, alineadas con el catálogo del docente ("Decisiones típicas del
estilo"). Cada ADR indica dónde se cumple en el código para que una auditoría pueda verificarlo.

| ADR | Decisión típica | Catálogo | Estado |
|---|---|---|---|
| [CS-001](CS-001-cliente-delgado.md) | Cliente delgado (SSR/MPA) | ADR-01 | Aceptado |
| [CS-002](CS-002-contrato-http.md) | Contrato HTTP con formularios + correlación (ADR-09) | ADR-02 · ADR-04 · ADR-09 | Aceptado |
| [CS-003](CS-003-sesion-en-servidor.md) | Sesión guardada en el servidor | ADR-08 | **Reemplazado por CS-004** |
| [CS-004](CS-004-servidor-sin-estado.md) | Servidor sin estado con tokens y replicable | ADR-08 · ADR-11 | Aceptado |
| [CS-005](CS-005-servidor-autoridad.md) | El servidor es la autoridad de la validación | ADR-03 | Aceptado |
| [CS-006](CS-006-inferencia-ia.md) | Inferencia de IA en el servidor (no se usa en esta versión) | ADR-12 · ADR-14 · ADR-15 | Aceptado (no aplica) |
| — | Modo sin conexión | ADR-03 · ADR-04 | No se desarrolla (ejercicio propuesto) |
| [CS-007](CS-007-riesgos-laboratorio.md) | Riesgos aceptados en laboratorio (HTTP sin TLS) | — | Aceptado |
