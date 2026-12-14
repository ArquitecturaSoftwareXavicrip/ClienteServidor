# AUDITORÍA TÉCNICA — FASE 1: Proyecto Gym Cliente-Servidor

> **Registro histórico**: Este documento conserva intactos los hallazgos verificados durante la Fase 1 sobre el estado base del repositorio `Proyecto-Gym` (rama `main`, commit `1adcf82`), antes de iniciar cualquier modificación en fases posteriores.

---

## 1. Resumen del estado actual

### Verificación de repositorio y Git (al momento de la auditoría)
- **Remoto configurado**: `origin -> https://github.com/rafapalacios5/Proyecto-Gym.git` (derivación del repositorio docente `ArquitecturaSoftwareXavicrip/ClienteServidor`).
- **Rama auditada**: `main` sincronizada con `origin/main` (HEAD `1adcf82 agregar controlador instructor`).
- **Estado del working tree**: limpio, sin modificaciones pendientes ni archivos sin seguimiento.
- **Entorno local al momento de la auditoría**: no se encontraron instalados `php`, `psql` ni `composer`; la auditoría se realizó por inspección directa de todo el código fuente, esquema SQL, workflows y scripts.

### Clasificación global de hallazgos

| Categoría | Hallazgos verificados |
| :--- | :--- |
| **Implementado y verificado** | • Router frontal en `public/index.php` con despacho `?controller=&action=`.<br>• Conexión Singleton a PostgreSQL vía `PDO` con `ATTR_EMULATE_PREPARES => false` en `config/database.php`.<br>• CRUD de Miembros (`models/Member.php`, `controllers/MemberController.php`, `views/members/*`).<br>• CRUD de Clases (`models/Class.php`, `controllers/ClassController.php`, `views/classes/*`).<br>• Listado y registro de Pagos (`models/Payment.php`, `controllers/PaymentController.php`, `views/payments/*`).<br>• Esquema SQL base con 4 tablas (`members`, `classes`, `membership_types`, `payments`) en `database/schema.sql`.<br>• Prepared statements en consultas parametrizadas existentes.<br>• 3 workflows de GitHub Actions (`.github/workflows/ci-cd.yml`, `security.yml`, `deploy.yml`). |
| **Documentado, pero no verificado** | • Ejecución real en runtime PHP + PostgreSQL en el equipo local.<br>• Ejecución real de `phpcs`, `phpstan`, Snyk y TruffleHog en GitHub Actions.<br>• Instalación bajo XAMPP/WAMP en Windows (`INSTALACION_WINDOWS.md`).<br>• Funcionamiento efectivo en dos nodos físicos/virtuales.<br>• Cobertura PHPUnit mencionada en `DEVSECOPS.md`. |
| **No implementado** | • Los 6 módulos de ampliación (Servicios, Casilleros, Rutinas, Alimentación/Dietas, Accesos, Productos).<br>• Autenticación, gestión de sesiones, contraseñas y control de acceso por roles (RBAC).<br>• Protección contra CSRF.<br>• Endpoints `/api/` o API REST documentados en `DESPLIEGUE_DOS_NODOS.md`.<br>• Pruebas unitarias (`phpunit.xml` y carpeta `tests/`).<br>• Variables de entorno (`.env` / `getenv()`).<br>• Despliegue real automatizado en `deploy.yml`.<br>• Índices explícitos sobre claves foráneas.<br>• Tabla `instructors`, `views/instructors/*`, registro en router y menú del módulo Instructores. |
| **Requiere corrección** | • **XSS reflejado** en `public/index.php:66` al imprimir `$action` sin escapar.<br>• **Eliminación por HTTP `GET`** en Miembros, Clases e Instructores y falta de validación `REQUEST_METHOD === 'POST'`.<br>• **Credenciales en Git** (`config/database.php` con `DB_USER = 'xavicrip'`, `DB_PASS = ''`) y `#config/database.php` comentado en `.gitignore`.<br>• **Exposición de errores internos** (`$e->getMessage()` vía `die()` con HTTP 200) y falta de captura de `Throwable`.<br>• **Validaciones incompletas** (sin validar enums `CHECK`, enteros estrictos, fechas/horas, longitudes ni existencia de FKs).<br>• **Despliegue de dos nodos inoperativo** en `deploy-cliente.sh` (assets fuera de `public/` -> 404, doble `const SERVER_URL`, HTML completo anidado en `innerHTML`, enlaces y `delete` rotos) y `deploy-servidor.sh` (`USE_SUDO` sin definir, expansión rota de `$1` en `.htaccess`).<br>• **Pipeline DevSecOps defectuoso**: `continue-on-error: true` y `|| true`, `find -exec php -l \;` siempre retorna 0, falso positivo `exec` en `->execute(`, error de opción en `grep -r "->query("`, `security.yml` no detecta `DB_PASS`, `deploy.yml` no depende de CI.<br>• **Semilla no idempotente** en `classes` (`ON CONFLICT DO NOTHING` sin restricción `UNIQUE`).<br>• **Autoloader inconsistente** (`models/Class.php` vs `ClassModel`; `config/database.php` vs `Database`). |

---

## 2. Arquitectura realmente implementada (base auditada)

- **Aplicación base real**: PHP monolítico con **SSR (Server-Side Rendering)** y patrón **MVC**.
  - **Cliente (Navegador)**: recibe HTML completo con `views/layouts/header.php` y `footer.php`, `public/assets/css/style.css` y mejoras mínimas de UX en `public/assets/js/main.js`. No usa `fetch()` ni AJAX.
  - **Servidor (PHP + PostgreSQL)**: `public/index.php` despacha a `MemberController`, `ClassController` o `PaymentController`, que invocan modelos PDO y renderizan vistas completas o emiten redirecciones `302` (PRG).
- **Incoherencia con `DESPLIEGUE_DOS_NODOS.md`**: dicha guía y `deploy-cliente.sh` intentaban montar un frontend estático con `fetch()` y CORS y referenciaban `/api/`, pero el servidor PHP no exponía endpoints JSON ni vistas parciales.

---

## 3. Estructura del proyecto (base auditada)

- `config/database.php`
- `models/`: `Member.php`, `Class.php` (`ClassModel`), `Payment.php`, `Instructor.php` *(sin tabla SQL)*
- `controllers/`: `MemberController.php`, `ClassController.php`, `PaymentController.php`, `InstructorController.php` *(sin registrar ni vistas)*
- `views/`: `layouts/`, `members/`, `classes/`, `payments/`
- `public/`: `index.php`, `.htaccess`, `assets/css/style.css`, `assets/js/main.js`
- `database/schema.sql`
- `.github/workflows/`: `ci-cd.yml`, `security.yml`, `deploy.yml`
- Scripts y configuración: `composer.json`, `.phpcs.xml`, `phpstan.neon`, `.gitignore`, `run.sh`, `setup-db.sh`, `run-pipeline.sh`, `deploy-cliente.sh`, `deploy-servidor.sh`.

---

## 4. Tecnologías y dependencias (base auditada)

- **PHP**: `>=7.4` en `composer.json`, `8.1` en GitHub Actions; extensiones `ext-pdo` y `ext-pdo_pgsql`.
- **PostgreSQL**: documentado `>=12`; `postgres:14` en GitHub Actions.
- **Frontend**: HTML5, CSS3, JavaScript Vanilla (cero frameworks).
- **Composer (`require-dev`)**: `squizlabs/php_codesniffer:^3.7`, `phpstan/phpstan:^1.10`, `phpunit/phpunit:^9.5` (sin `composer.lock` ni `vendor/`).

---

## 5. Modelo de datos actual (base auditada en `database/schema.sql`)

4 tablas existentes:
1. `members` (`id`, `name`, `email UNIQUE`, `phone`, `registration_date`, `status CHECK ('active','inactive','suspended')`, `created_at`).
2. `classes` (`id`, `name`, `instructor VARCHAR(100)`, `schedule_time`, `schedule_days`, `capacity > 0`, `description`, `created_at`).
3. `membership_types` (`id`, `name UNIQUE`, `price >= 0`, `duration_days > 0`, `description`).
4. `payments` (`id`, `member_id FK -> members ON DELETE CASCADE`, `membership_type_id FK -> membership_types`, `amount >= 0`, `payment_date`, `payment_method CHECK ('cash','card','transfer')`, `notes`, `created_at`).

Hallazgos clave de BD:
- Sin índices explícitos (`CREATE INDEX`).
- Sin tabla `instructors` ni tabla `users`.
- Sin fechas explícitas de vigencia/cobertura en `payments`.
- Semilla de `classes` no idempotente (duplica filas al re-ejecutar `schema.sql`).

---

## 6. Estado de seguridad (base auditada)

- **Prepared Statements / SQLi**: implementados en consultas parametrizadas con `PDO::ATTR_EMULATE_PREPARES => false`.
- **XSS**: vulnerabilidad confirmada en `public/index.php:66` (`$action` sin escapar) y escape incompleto sin flags explícitos en vistas.
- **CSRF y HTTP**: ausente; eliminaciones ejecutadas vía `GET`; sin verificación `POST` en `store()`/`update()`.
- **Autenticación y autorización**: no implementadas (acceso completamente anónimo).
- **Router**: `method_exists()` sin lista blanca de acciones públicas.
- **Errores**: `die($e->getMessage())` exponiendo detalles internos de PostgreSQL con HTTP 200.
- **Credenciales**: `config/database.php` versionado en Git con usuario local hardcodeado.
- **Cabeceras HTTP de seguridad**: no configuradas.

---

## 7. Estado del pipeline DevSecOps (base auditada)

- `ci-cd.yml`: `find ... -exec php -l {} \;` oculta fallos; `phpcs`, `phpstan`, `composer audit`, `phpunit` y 3 checks `grep` llevan `continue-on-error: true`/`|| true`; `grep` de `exec` da falso positivo con `->execute(`; `grep -r "->query("` falla por opción inválida; `psql` corre sin `ON_ERROR_STOP=1`; `notify` imprime `✅` estáticos con `if: always()`.
- `security.yml`: Snyk y TruffleHog con `continue-on-error: true`; `composer audit` sin `composer.lock`; regex de contraseñas no detecta `DB_PASS`.
- `deploy.yml`: independiente del CI; solo empaqueta `deploy.tar.gz` (incluyendo `config/database.php`) como artifact sin desplegar.

---

## 8. Estado del despliegue de dos nodos (base auditada)

- **No operativo** en el estado base por: desfase de rutas `cliente/assets/` vs `cliente/public/` (404), redeclaración `const SERVER_URL` (`SyntaxError`), anidamiento de HTML completo con `innerHTML`, interceptación errónea de enlaces `create`/`edit`/`delete`, variable `USE_SUDO` sin definir en `deploy-servidor.sh`, expansión de `$1` en `.htaccess`, y sugerencia insegura de `listen_addresses = '*'` en `DESPLIEGUE_DOS_NODOS.md`.

---

## 9. Problemas, riesgos y recomendaciones iniciales de la Fase 1

1. Sanear seguridad base (variables de entorno, escape XSS, CSRF, `POST` para mutaciones, sesiones seguras, autenticación, RBAC y manejo seguro de errores).
2. Corregir el pipeline DevSecOps eliminando falsos positivos y haciendo bloqueantes los controles críticos.
3. Rediseñar la comunicación de dos nodos bajo un esquema coherente con PHP SSR (Nginx Reverse Proxy en Nodo 1 -> Nginx + PHP-FPM + PostgreSQL local en Nodo 2).
4. Definir y formalizar el módulo inconcluso de Instructores y la vigencia de membresías en `payments` antes de incorporar los seis módulos de ampliación.
