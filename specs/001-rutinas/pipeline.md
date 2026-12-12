# Resultados del pipeline (PR 1 del fork, 12-12-2026)

Los 8 trabajos terminaron en verde. Varios pasos usan `continue-on-error` o `|| true`, así que
verde no significa que todo se haya revisado. Esto dicen los registros:

| Revisión | Resultado real |
|---|---|
| PHPUnit (con PostgreSQL) | 36 pruebas, 63 aserciones, todas pasan. Cobertura total 27,6 % de líneas |
| Esquema y catálogo | Se cargan sin errores; 10 tablas |
| PHPStan nivel 5 | Sin errores |
| TruffleHog (secretos) | 378 fragmentos (2,1 MB) analizados; 0 secretos verificados y 0 sin verificar |
| composer audit | Sin vulnerabilidades |
| Credenciales en `config/` | Sin hallazgos |
| Consultas preparadas | Avisa de 5 `->query()` en modelos anteriores (SQL fijo, sin datos del usuario); el módulo tiene 0 |
| Salidas sin escapar | Todos los avisos son de vistas anteriores; el módulo tiene 0 |
| Funciones peligrosas | Falso positivo: `->execute()` y `->exec()` contienen "exec"; también revisa `vendor/` |
| PHP_CodeSniffer | Errores de estilo PSR-12 en todo el proyecto; no detiene |
| Snyk (umbral alto) | 3 dependencias de `composer.lock`, 0 problemas. No incluye las de desarrollo ni el código PHP propio |

## Revisiones que antes no analizaban nada

| Revisión | Causa | Arreglo |
|---|---|---|
| PHPStan | Se instalaba la versión 2, que rechaza `phpstan.neon` | Usar las versiones de `composer.json` |
| Consultas preparadas | `grep` tomaba `->query(` como opción | `grep -e` |
| TruffleHog | Sin historial: 0 bytes | `fetch-depth: 0` y rango automático |
| Snyk y composer audit | Sin dependencias instaladas | `composer install` previo (Snyk además necesita el secreto `SNYK_TOKEN`) |
