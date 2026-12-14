# Informe de Saneamiento Técnico y Seguridad — Fase 3

- **Rama de trabajo**: `feature/fase-3-saneamiento` (creada a partir de `main`, sin commits/push/merge aún).
- **Arquitectura respetada**: **Arquitectura A** (PHP 8.x tradicional + MVC + SSR + Nginx Reverse Proxy en Nodo 1 -> Nginx + PHP-FPM + PostgreSQL local en Nodo 2).
- **Alcance respetado**: No se implementaron los seis módulos principales (Servicios, Casilleros, Rutinas, Dietas, Accesos ni Productos); únicamente el saneamiento técnico, seguridad, autenticación/RBAC (ADR-005), vigencia de membresías (ADR-004), módulo completo de Instructores (ADR-003), pipeline DevSecOps y preparación de dos nodos.

---

## 1. Problemas corregidos

1. **Credenciales en Git (`config/database.php`)**: se eliminaron `DB_USER = 'xavicrip'` y `DB_PASS = ''`; ahora se leen desde variables de entorno vía `config/Env.php` (`.env` excluido en `.gitignore`, plantilla `.env.example` sin secretos). *Recomendación*: si alguna contraseña real fue usada en entornos previos con el usuario publicado en el commit `d2832c1`, debe rotarse.
2. **XSS reflejado en Front Controller (`public/index.php`)**: eliminado `die('Acción no encontrada: ' . $action)`. Toda salida en vistas y página de error (`views/errors/error.php`) pasa por `Security::e()` (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`).
3. **Eliminaciones por HTTP `GET` y ausencia de CSRF**: todas las mutaciones (`store`, `update`, `delete`, `deactivate`, `activate`, `toggleStatus`, `login`, `logout`) exigen ahora `POST` + token CSRF verificado con `hash_equals()` y aplican Post/Redirect/Get (PRG).
4. **Enrutamiento abierto y exposición de errores internos**: `public/index.php` ahora exige lista blanca de controladores, lista blanca de acciones públicas + método HTTP (`GET`/`POST`), captura `Throwable`, registra en `error_log` sin exponer `$e->getMessage()` y responde códigos HTTP semánticos (`403`, `404`, `405`, `500`).
5. **Ausencia de autenticación y autorización**: implementadas sesiones PHP seguras (`HttpOnly`, `SameSite=Lax`, `Secure` en HTTPS, `session_regenerate_id(true)`, timeout por inactividad), contraseñas con `password_hash()`/`password_verify()`, `AuthController`, `UserController` y matriz RBAC centralizada (`config/Permissions.php`) con los 3 roles aprobados (`admin`, `employee`, `instructor`).
6. **Validaciones débiles en controladores**: centralizadas en `config/Validator.php` (enteros estrictos, decimales, fechas `Y-m-d`, horas `H:i`, listas blancas de enums, existencia de FKs y políticas de contraseñas).
7. **Módulo inconcluso de Instructores (ADR-003)**: completada la tabla `instructors`, CRUD completo + vista individual `show` + desactivación/reactivación lógica, registro en router y navegación, y relación `classes.instructor_id -> instructors(id)`. Sin relación con dietas.
8. **Falta de cobertura real en `payments` (ADR-004)**: añadidas columnas `coverage_start_date` y `coverage_end_date`, `CHECK chk_payments_coverage_dates`, backfill idempotente que no inventa fechas faltantes, y lógica de continuidad para renovaciones anticipadas en `Payment::calculateCoveragePeriod()`.
9. **Pipeline DevSecOps permisivo y con falsos positivos**: eliminados `continue-on-error: true` y `|| true` de controles obligatorios, corregido el bucle de `php -l`, corregidos los `grep` SAST (`exec`/`execute`, `->query(`), añadida doble ejecución idempotente de `schema.sql` con `ON_ERROR_STOP=1`, integrada suite PHPUnit, condicionado Snyk a `SNYK_TOKEN` sin falsos aprobados y ligado `deploy.yml` al éxito del CI.
10. **Despliegue de dos nodos roto**: reescritos `deploy-cliente.sh` (Nginx Reverse Proxy puro en Nodo 1, sin PHP ni PostgreSQL ni SPA/CORS), `deploy-servidor.sh` (Nginx + PHP-FPM + PostgreSQL en `localhost` en Nodo 2, corrigiendo `USE_SUDO` y permisos), `DESPLIEGUE_DOS_NODOS.md` e `INSTRUCCIONES_EJECUCION.md`.
11. **Semilla no idempotente de `classes` y autoloader inconsistente**: añadida clave única `uq_classes_name_time_days` con `ON CONFLICT ... DO NOTHING` y `config/autoload.php` compatible con PSR-12 y Linux case-sensitive.

---

## 2. Archivos creados y modificados

### Archivos creados
- `AUDITORIA_TECNICA_FASE1.md` *(referencia histórica intacta de Fase 1)*
- `INFORME_SANEAMIENTO_FASE3.md`
- `.env.example`
- `config/autoload.php`, `config/Env.php`, `config/Security.php`, `config/Validator.php`, `config/Permissions.php`, `config/Auth.php`
- `models/User.php`
- `controllers/AuthController.php`, `controllers/UserController.php`
- `database/migrations/2026_03_fase3_saneamiento.sql`, `database/seed_users.php`
- `views/errors/error.php`, `views/auth/login.php`
- `views/users/{index,create,edit}.php`
- `views/instructors/{index,show,create,edit}.php`
- `phpunit.xml`, `tests/bootstrap.php`
- `tests/Unit/{SecurityAndValidatorTest,PermissionsAndAuthTest,PaymentCoverageTest}.php`
- `tests/Integration/DatabaseSchemaIntegrationTest.php`

### Archivos modificados
- `.gitignore`, `.phpcs.xml`, `phpstan.neon`, `composer.json`
- `config/database.php`, `public/index.php`, `public/.htaccess`, `public/assets/css/style.css`, `public/assets/js/main.js`
- `models/{Member,Class,Payment,Instructor}.php`
- `controllers/{MemberController,ClassController,PaymentController,InstructorController}.php`
- `views/layouts/{header,footer}.php`, `views/members/{index,create,edit}.php`, `views/classes/{index,create,edit}.php`, `views/payments/{index,create}.php`
- `database/schema.sql`
- `.github/workflows/{ci-cd,security,deploy}.yml`
- `run-pipeline.sh`, `deploy-cliente.sh`, `deploy-servidor.sh`, `setup-db.sh`, `run.sh`
- `GEMINI.md`, `DESPLIEGUE_DOS_NODOS.md`, `INSTRUCCIONES_EJECUCION.md`, `docs/arquitectura/{arquitectura-actual,decisiones-arquitectonicas}.md`, `docs/seguridad/{criterios-seguridad,criterios-devsecops}.md`, `docs/desarrollo/{estrategia-pruebas,plan-desarrollo}.md`

---

## 3. Cambios en base de datos

- **Nuevas tablas**: `users` (ADR-005), `instructors` (ADR-003).
- **Alteraciones aditivas compatibles**:
  - `classes.instructor_id INTEGER REFERENCES instructors(id) ON DELETE SET NULL` + enlace automático por nombre para filas previas.
  - `payments.coverage_start_date DATE`, `payments.coverage_end_date DATE` + `CHECK chk_payments_coverage_dates` + backfill idempotente en orden cronológico por miembro. Los registros históricos sin `payment_date` o sin `duration_days > 0` permanecen en `NULL` (sin inventar fechas) y se alertan en `views/payments/index.php` para revisión manual.
- **Índices nuevos**: `idx_users_role_status`, `idx_instructors_status`, `idx_classes_instructor_id`, `uq_classes_name_time_days`, `idx_payments_member_date`, `idx_payments_membership_type_id`, `idx_payments_member_coverage`.
- **Estado de ejecución**: scripts listos e idempotentes; **pendientes de ejecución en PostgreSQL real** por ausencia de `psql` en el equipo local.

---

## 4. Pruebas ejecutadas vs. pruebas pendientes

### Ejecutadas y verificadas localmente (sin runtime PHP/PostgreSQL)
- `./run-pipeline.sh`: estructura completa (`OK`), controles SAST sin falsos positivos (`OK`), sintaxis `bash -n` de los 5 scripts shell (`OK`).
- `./deploy-cliente.sh 192.168.1.20 80 192.168.1.10 --dry-run` y `./deploy-servidor.sh 192.168.1.10 80 --dry-run`: configuración Nginx generada correctamente para Arquitectura A.
- Validación estática con Python 3.14: JSON (`composer.json`), XML (`phpunit.xml`, `.phpcs.xml`), cero `continue-on-error`/`|| true` en `.github/workflows/*.yml`, 25 archivos PHP revisados con 0 líneas >120 caracteres, 0 espacios finales, 0 `require` de nivel superior en clases (`PSR1.Files.SideEffects`), 0 llamadas a `die()`, 0 `onclick=` inline en `views/` y 100 % de formularios `POST` protegidos con `Security::csrfField()`.

### Pendientes de verificación en entorno con PHP 8.1+, Composer, PostgreSQL 14+ y Nginx
- `php -l`, `composer install`, `./vendor/bin/phpcs`, `./vendor/bin/phpstan`, `composer audit`.
- Ejecución de `database/schema.sql` (2 veces con `ON_ERROR_STOP=1`) y `database/migrations/2026_03_fase3_saneamiento.sql` en PostgreSQL 14+.
- Ejecución de `php database/seed_users.php` y pruebas de regresión manuales en navegador (login, RBAC, CRUD Miembros/Clases/Pagos/Instructores/Usuarios, renovaciones anticipadas).
- Ejecución de `./vendor/bin/phpunit --testdox` (unitarias e integración PostgreSQL).
- Ejecución real de GitHub Actions (`ci-cd.yml`, `security.yml`, `deploy.yml`) tras autorización de push, y verificación en dos nodos reales con Nginx + PHP-FPM + firewall.

---

## 5. Riesgos restantes y limitaciones del entorno

1. **Limitación del entorno local**: no están instalados `php`, `composer`, `psql`, `nginx` ni `docker`, por lo que ninguna verificación de ejecución en vivo pudo correr en esta máquina. **El sistema no debe declararse listo para producción hasta completar las verificaciones de ejecución pendientes.**
2. **Secretos en historial Git previo**: el commit histórico `d2832c1` contiene el `config/database.php` original (`DB_USER = 'xavicrip'`, `DB_PASS = ''`); se recomienda rotar credenciales reales si existieran en algún entorno y verificar TruffleHog al subir la rama.
3. **Token de Snyk (`SNYK_TOKEN`)**: si no se configura en GitHub Secrets, el escaneo Snyk se omitirá explícitamente (sin marcarse como aprobado).
4. **Rate limiting / bloqueo por fuerza bruta en login**: no se implementó limitación por IP/intentos en esta fase; recomendable en endurecimiento posterior (nivel Nginx `limit_req_zone` y/o tabla de intentos).
5. **Archivos de Skills del agente**: `.agents/` y `skills-lock.json` permanecen sin seguimiento en el working tree (instalados previamente); conviene decidir si se excluyen en `.gitignore` antes del commit.
