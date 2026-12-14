# Criterios de Calidad y Estrategia DevSecOps

> **Estado actualizado (Fase 3)**: Los workflows `.github/workflows/ci-cd.yml`, `security.yml` y `deploy.yml`, así como `run-pipeline.sh`, `phpunit.xml`, `.phpcs.xml` y `phpstan.neon`, fueron **corregidos en la rama `feature/fase-3-saneamiento`** eliminando `continue-on-error: true` y `|| true` de controles obligatorios, corrigiendo los checks SAST y agregando pruebas PHPUnit e idempotencia SQL con `ON_ERROR_STOP=1`. La ejecución efectiva de GitHub Actions y las pruebas negativas (`PN-01` a `PN-06`) quedan pendientes de ejecución cuando se autorice subir la rama o ejecutar el pipeline con PHP/Composer/PostgreSQL.

---

## 1. Diagnóstico del pipeline actual (Auditoría Fase 1)

El repositorio posee `.github/workflows/ci-cd.yml`, `.github/workflows/security.yml`, `.github/workflows/deploy.yml`, `composer.json`, `.phpcs.xml`, `phpstan.neon` y `run-pipeline.sh`. Sin embargo, el pipeline actual presenta defectos críticos que impiden confiar en su resultado:

| Archivo | Defecto verificado en Fase 1 | Impacto |
| :--- | :--- | :--- |
| `ci-cd.yml` | `find . -name "*.php" ... -exec php -l {} \;` | Siempre devuelve código `0` aunque existan errores de sintaxis PHP. |
| `ci-cd.yml` | `phpcs` y `phpstan` ejecutan con `\|\| true` y `continue-on-error: true` | Los fallos de PSR-12 y análisis estático nunca bloquean el pipeline. |
| `ci-cd.yml` | `grep` de funciones peligrosas incluye `exec` sin límite de palabra | Falso positivo constante contra `$stmt->execute(` en todos los modelos. |
| `ci-cd.yml` | `grep -r "->query("` sin `-e` ni `--` | Falla por sintaxis de opción inválida (`invalid option -- >`). |
| `ci-cd.yml` | `grep` de `echo.*\$` sin `htmlspecialchars` | Falso positivo en expresiones seguras (ternarios CSS, `number_format`, mensajes de lista blanca) y ocultado por `continue-on-error: true`. |
| `ci-cd.yml` | `psql -f database/schema.sql` sin `-v ON_ERROR_STOP=1` | Errores SQL parciales pueden pasar desapercibidos. |
| `ci-cd.yml` | `unit-tests` busca `phpunit.xml` inexistente; `dependency-check` solo hace `cat composer.json` | Sin pruebas automatizadas ni auditoría real en esos jobs. |
| `ci-cd.yml` | `build` imprime `❌` sin `exit 1`; `notify` imprime `✅` estáticos con `if: always()` | Reporta éxito engañoso incluso ante fallos. |
| `security.yml` | `composer audit` corre sin `composer.lock` y con `\|\| true`; Snyk/TruffleHog con `continue-on-error: true` | Resultados no bloqueantes y reporte `security-report.md` estático. |
| `security.yml` | Regex `password.*=.*['"].*['"]` en minúsculas | Falso negativo: no detecta `DB_PASS`, `API_KEY` ni credenciales en mayúsculas. |
| `deploy.yml` | No depende de `ci-cd.yml` ni de `security.yml` y empaqueta `config/database.php` | Puede generar paquete desplegable con código roto o inseguro. |

---

## 2. Los 10 criterios obligatorios para todo incremento futuro

Todo incremento de código (saneamiento y cada uno de los 6 módulos) deberá cumplir estos **10 criterios verificables**:

1. **Estándar PSR-12 (`PHP_CodeSniffer`)**:
   - Todo archivo PHP en `config/`, `models/`, `controllers/` y `public/index.php` debe pasar `.phpcs.xml` sin errores.
2. **Análisis estático (`PHPStan` nivel 5)**:
   - Revisar primero las limitaciones actuales del proyecto (propiedades sin tipo, retorno `string|false` de `PDO::lastInsertId()`, clases con archivo de distinto nombre como `Class.php`/`ClassModel`, superglobales sin validar).
   - Corregir la configuración (`phpstan.neon`) y tipar los archivos nuevos y saneados para que `phpstan analyse --level=5` pase sin errores ni supresiones injustificadas.
3. **Validación de sintaxis PHP (`php -l`)**:
   - Debe ejecutarse verificando realmente el código de salida por archivo (por ejemplo con bucle `while` o `xargs -n1 php -l`) sobre todo archivo `.php`.
4. **Pruebas de integración de base de datos (PostgreSQL)**:
   - Ejecutar `database/schema.sql` con `psql -v ON_ERROR_STOP=1` **dos veces consecutivas** para verificar sintaxis **e idempotencia**.
   - Verificar existencia de todas las tablas esperadas, claves foráneas, restricciones `CHECK`, índice único parcial de casilleros y ausencia de filas duplicadas tras la segunda ejecución.
5. **Pruebas de seguridad**:
   - Verificar ausencia de funciones de ejecución insegura usando límites de palabra (`\b(eval|exec|system|shell_exec|passthru|proc_open|popen)\s*\(`) sin confundir `->execute(`.
   - Verificar presencia de protección CSRF y control de acceso en pruebas automatizadas.
6. **Auditoría de dependencias (`composer audit`)**:
   - Versionar `composer.lock` o ejecutar `composer install` previo y correr `composer audit` de forma bloqueante ante vulnerabilidades conocidas.
   - Mantener Snyk como complemento opcional si `SNYK_TOKEN` está configurado.
7. **Detección de secretos**:
   - Mantener TruffleHog (o Gitleaks) en modo **bloqueante** ante secretos verificados y ampliar la regla sobre `config/` para detectar `DB_PASS`, `PASSWORD`, `SECRET`, `TOKEN` hardcodeados (case-insensitive).
8. **Verificación de consultas SQL**:
   - Corregir la regla (`grep -rnE -- "->query\("`) prohibiendo variables interpoladas (`$`) dentro de `->query(` o `->prepare(` (evitando concatenaciones SQLi) y exigiendo Prepared Statements en toda consulta parametrizada.
9. **Verificación de escape de salidas**:
   - Utilizar un helper de escape único (ej. `e(...)`) y auditar que todas las salidas de datos dinámicos en `views/` pasen por `e()` o `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.
10. **Pruebas funcionales y unitarias por módulo**:
    - Configurar `phpunit.xml` y carpeta `tests/` cubriendo validaciones, reglas de negocio, transacciones (casilleros y productos), control de accesos y pruebas negativas de seguridad.

---

## 3. Política de bloqueo del pipeline

### Controles obligatorios bloqueantes (prohibido `continue-on-error: true` o `|| true`)
- Sintaxis PHP (`php -l`).
- `PHP_CodeSniffer` (PSR-12).
- `PHPStan` (nivel 5).
- Pruebas de esquema e idempotencia en PostgreSQL (`ON_ERROR_STOP=1`).
- Validación de seguridad de código (funciones peligrosas, concatenación SQL, secretos hardcodeados en `config/`).
- Auditoría de dependencias (`composer audit`).
- Pruebas PHPUnit (unitarias e integración).
- Dependencia estricta de `deploy.yml` respecto al éxito del pipeline de CI/Seguridad (mediante `workflow_run` o job dependiente en un workflow unificado).

### Controles informativos permitidos como opcionales
- Herramientas externas que dependan de tokens de terceros no presentes en forks educativos (ej. Snyk si `secrets.SNYK_TOKEN` está vacío): deben omitirse condicionalmente (`if: env.SNYK_TOKEN != ''`) en lugar de fallar en silencio con `continue-on-error: true`.

---

## 4. Correcciones planificadas para el pipeline (Incremento 2 del Plan de Desarrollo)

1. Corregir el bucle de `php -l` en `ci-cd.yml` y `deploy.yml` para propagar cualquier fallo.
2. Usar `composer install` una sola vez (o cacheado) en vez de `composer require --dev` durante la ejecución de `code-quality`.
3. Eliminar `|| true` y `continue-on-error: true` de `phpcs`, `phpstan`, `composer audit`, `phpunit` y checks de seguridad obligatorios.
4. Reemplazar los 3 `grep` defectuosos por expresiones válidas con `-E` y `--` sin falsos positivos en `->execute(`.
5. Agregar `-v ON_ERROR_STOP=1` y doble ejecución de `database/schema.sql` en `database-tests`, actualizando el conteo mínimo y verificación de tablas conforme se incorporen los módulos.
6. Corregir `build` para fallar (`exit 1`) si falta un directorio obligatorio y corregir `notify` para reportar el estado real de los jobs (`needs.*.result`).
7. En `security.yml`, mejorar la detección case-insensitive de credenciales hardcodeadas y generar `security-report.md` con resultados reales.
8. En `deploy.yml`, condicionar el empaquetado al éxito del CI y **excluir** credenciales locales (`config/.env` o secretos) del tarball `deploy.tar.gz`.
9. Alinear `run-pipeline.sh` local con los mismos criterios reales (`php -l`, `phpcs`, `phpstan`, `phpunit`, validación PostgreSQL).

---

## 5. Pruebas de verificación del pipeline (Cómo comprobar que realmente bloquea)

Antes de dar por terminado el Incremento 2 (correcciones DevSecOps), se deberá ejecutar en una rama de prueba temporal (sin fusionar el cambio inseguro) una batería de **pruebas negativas de control**:

| Prueba negativa | Cambio inseguro simulado | Comportamiento esperado del pipeline |
| :--- | :--- | :--- |
| **PN-01** | Introducir error de sintaxis PHP en un archivo | `code-quality` falla y bloquea `build` y `deploy`. |
| **PN-02** | Introducir infracción PSR-12 o error de tipo PHPStan | `code-quality` falla y bloquea el merge. |
| **PN-03** | Introducir `eval($_GET['x'])` o concatenación `"SELECT ... " . $id` | `security-scan` falla y bloquea `build`. |
| **PN-04** | Introducir `DB_PASS = 'secreto123'` en `config/` | `security.yml` falla inmediatamente. |
| **PN-05** | Introducir error SQL o duplicación no idempotente en `schema.sql` | `database-tests` falla con `ON_ERROR_STOP=1`. |
| **PN-06** | Hacer fallar una aserción de PHPUnit | `unit-tests` falla y bloquea el pipeline. |

Solo cuando todas las pruebas negativas **fallen donde deben fallar** y la rama limpia **pase en verde**, se considerará validado el pipeline DevSecOps.

---

## 6. Referencias relacionadas

- [Criterios de Seguridad](./criterios-seguridad.md)
- [Plan de Desarrollo](../desarrollo/plan-desarrollo.md)
- [Estrategia de Pruebas](../desarrollo/estrategia-pruebas.md)
- [Reglas Obligatorias de Desarrollo](../desarrollo/reglas-obligatorias.md)
