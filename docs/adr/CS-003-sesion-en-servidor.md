# CS-003 – Sesión guardada en el servidor

**Estado:** Reemplazado por [CS-004](CS-004-servidor-sin-estado.md) · **Catálogo:** ADR-08

## Decisión original
Guardar la sesión del usuario en el SERVIDOR (`session_start()` de PHP, archivos en el contenedor).

## Por qué se reemplazó
Las sesiones en archivos atan cada usuario a una réplica: al agregar una segunda réplica del SERVIDOR,
los formularios fallan al cambiar de réplica. Esto contradice el escalado (ADR-11). Ver CS-004.
