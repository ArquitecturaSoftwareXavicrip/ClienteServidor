# Resultados del pipeline (PR 1 del fork, 12-12-2026)

Los 8 trabajos terminaron en verde. Varios pasos usan `continue-on-error` o `|| true`, así que
verde no significa que todo se haya revisado. Esto dicen los registros:

| Revisión | Resultado real |
|---|---|
| PHPUnit (con PostgreSQL) | 36 pruebas, 63 aserciones, todas pasan. Cobertura total 27,6 % de líneas |
| Esquema y catálogo | Se cargan sin errores; 10 tablas |
| composer audit (Security Analysis) | Sin vulnerabilidades |
| Salidas sin escapar | Falla sin detener: todos los hallazgos son de vistas anteriores; el módulo tiene 0 |
| Funciones peligrosas | Falla sin detener: `->execute()` y `->exec()` contienen "exec"; también revisa `vendor/` |
| Consultas preparadas | **No revisa**: `grep` toma `->query(` como opción |
| PHPStan | **No analizó en CI**: se instala la versión 2 y rechaza `phpstan.neon` (en local, con la 1, pasa) |
| PHP_CodeSniffer | 283 errores de estilo PSR-12 en el proyecto; no detiene |
| Snyk | **No analizó**: sin `SNYK_TOKEN` y sin archivos de dependencias que soporte |
| TruffleHog (secretos) | **Analizó 0 bytes**: no encontró la rama base `main` |
| `composer audit` (Deep Security) | **No revisó**: no instala las dependencias |
| Credenciales en `config/` | Sin hallazgos |
