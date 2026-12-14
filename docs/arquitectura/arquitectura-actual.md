# Arquitectura Actual del Proyecto (Estado Post-Fase 3)

> **Referencia histórica**: El estado previo al saneamiento se conserva intacto en [AUDITORIA_TECNICA_FASE1.md](../../AUDITORIA_TECNICA_FASE1.md). Este documento refleja el estado técnico real tras los cambios implementados en la rama `feature/fase-3-saneamiento`.

---

## 1. Arquitectura implementada

La aplicación opera bajo **Arquitectura A: PHP 8.x tradicional + MVC + SSR + PostgreSQL vía PDO**, preparada para despliegue distribuido en dos nodos:

- **Nodo 1 (Reverse Proxy)**: `deploy-cliente.sh` genera configuración pura de **Nginx Reverse Proxy** hacia el Nodo 2 (sin PHP, sin PostgreSQL, sin credenciales, sin SPA ni CORS).
- **Nodo 2 (Servidor de Aplicación)**: `deploy-servidor.sh` prepara **Nginx + PHP-FPM + código MVC SSR + PostgreSQL local (`127.0.0.1:5432`)** con `.env` fuera de Git.

---

## 2. Componentes implementados por capa

| Capa | Archivos reales | Estado |
| :--- | :--- | :--- |
| **Front Controller** | `public/index.php`, `public/.htaccess` | Endurecido: autoloader, cabeceras de seguridad, sesiones seguras, lista blanca de controladores/acciones/métodos HTTP, RBAC y captura global de `Throwable`. |
| **Núcleo de configuración y seguridad** | `config/autoload.php`, `config/Env.php`, `config/database.php`, `config/Security.php`, `config/Validator.php`, `config/Permissions.php`, `config/Auth.php` | Implementado (sin credenciales hardcodeadas; PSR-12 y tipado estricto para PHPStan nivel 5). |
| **Modelos** | `models/User.php`, `models/Member.php`, `models/Class.php` (`ClassModel`), `models/Payment.php`, `models/Instructor.php` | Implementados con Prepared Statements, transacciones en `Payment::create()` y soporte ADR-003/ADR-004/ADR-005. |
| **Controladores** | `controllers/AuthController.php`, `controllers/UserController.php`, `controllers/MemberController.php`, `controllers/ClassController.php`, `controllers/PaymentController.php`, `controllers/InstructorController.php` | Implementados con verificación de permisos en servidor, validación estricta y `POST` + CSRF en mutaciones. |
| **Vistas SSR** | `views/layouts/*`, `views/errors/error.php`, `views/auth/login.php`, `views/users/*`, `views/members/*`, `views/classes/*`, `views/payments/*`, `views/instructors/*` | Escapadas con `Security::e()`, formularios `POST` + CSRF sin JS inline (compatible con CSP). |
| **Base de datos** | `database/schema.sql`, `database/migrations/2026_03_fase3_saneamiento.sql`, `database/seed_users.php` | 6 tablas (`users`, `members`, `instructors`, `classes`, `membership_types`, `payments`) con backfill idempotente de cobertura e índices. |
| **Pruebas y DevSecOps** | `phpunit.xml`, `tests/bootstrap.php`, `tests/Unit/*`, `tests/Integration/*`, `.github/workflows/{ci-cd,security,deploy}.yml`, `run-pipeline.sh` | Workflows bloqueantes corregidos y suite PHPUnit lista para ejecución en GitHub Actions / entorno PHP+PostgreSQL. |

---

## 3. Alcance aún no implementado (reservado para Fase 4+)

No se han implementado todavía los seis módulos principales de ampliación:
- Servicios (`services`, `member_services`)
- Casilleros (`lockers`, `locker_assignments`)
- Rutinas de ejercicios (`workout_routines`, `routine_exercises`)
- Alimentación y dietas semanales (`diet_plans`, `diet_meals`)
- Accesos (`access_logs`)
- Productos del gimnasio (`products`, `product_sales`, `product_stock_movements`)
