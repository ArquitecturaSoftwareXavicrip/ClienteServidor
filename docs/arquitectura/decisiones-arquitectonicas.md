# Registro de Decisiones Arquitectónicas (ADR)

Este documento registra las decisiones técnicas vinculantes del proyecto y su estado actualizado tras la **Fase 3**.

---

## ADR-001 — Adopción de la Arquitectura A (PHP + MVC + SSR + Nginx Reverse Proxy)

- **Estado**: **Aprobada e Implementada en scripts/documentación (Fase 3)**
- **Decisión**: Adoptar **Arquitectura A**:
  - **Nodo 1**: Nginx como Reverse Proxy puro (sin PHP, sin PHP-FPM, sin PostgreSQL, sin credenciales de BD).
  - **Nodo 2**: Nginx + PHP-FPM + PHP 8.x (MVC + SSR) + PostgreSQL local (`listen_addresses = 'localhost'`).
- **Implementación Fase 3**: `deploy-cliente.sh`, `deploy-servidor.sh` y `DESPLIEGUE_DOS_NODOS.md` actualizados y verificados estáticamente (`bash -n`, `--dry-run`); pendiente verificación en dos hosts/VMs reales con Nginx y PostgreSQL.

---

## ADR-002 — Conservación del Front Controller centralizado con listas blancas

- **Estado**: **Aprobada e Implementada (Fase 3)**
- **Decisión**: Conservar `public/index.php` (`?controller=<modulo>&action=<accion>`) reforzado con lista blanca de controladores, lista blanca de acciones públicas + método HTTP (`GET`/`POST`), verificación de autenticación/RBAC y captura global de `Throwable` sin exponer `$e->getMessage()`.

---

## ADR-003 — Completar el módulo de Instructores

- **Estado**: **Aprobada e Implementada (Fase 3)**
- **Decisión**: Completar la integración del módulo de Instructores:
  - Tabla `instructors` (`id`, `user_id`, `name`, `email`, `phone`, `specialization`, `hire_date`, `status`, timestamps) en `database/schema.sql` y migración idempotente.
  - Modelo `models/Instructor.php` y controlador `controllers/InstructorController.php` con CRUD completo + consulta individual (`show`) + desactivación/reactivación lógica (`POST` + CSRF).
  - Vistas `views/instructors/{index,show,create,edit}.php` e integración en `public/index.php` y `views/layouts/header.php`.
  - Relación con `classes` mediante `classes.instructor_id REFERENCES instructors(id) ON DELETE SET NULL` (conservando `classes.instructor` sincronizada).
  - En la Fase 4 se relacionará también con `workout_routines`. **No se relaciona con dietas.**

---

## ADR-004 — Vigencia de membresías en `payments` (`coverage_start_date` y `coverage_end_date`)

- **Estado**: **Aprobada e Implementada (Fase 3)**
- **Decisión**: Agregar a `payments`:
  - `coverage_start_date DATE`
  - `coverage_end_date DATE`
  - Restricción `CHECK chk_payments_coverage_dates` (`coverage_end_date >= coverage_start_date` o ambos `NULL`).
- **Regla de continuidad en renovaciones anticipadas**:
  - Si el miembro posee una cobertura cuya `coverage_end_date >= payment_date`, la renovación anticipada inicia como mínimo el día siguiente (`latest_coverage_end + 1 día`), impidiendo solapamiento.
  - En caso contrario, inicia en `payment_date`.
  - La cobertura dura exactamente `duration_days` días calendario inclusivos (`coverage_end_date = coverage_start_date + (duration_days - 1) días`).
  - **Backfill**: implementado de forma idempotente en `database/schema.sql` y `database/migrations/2026_03_fase3_saneamiento.sql`. Si un pago histórico carece de `payment_date` o `duration_days > 0`, **no se inventan fechas**; permanece `NULL` y aparece alertado para revisión manual en `PaymentController::index()`.

---

## ADR-005 — Autenticación, sesiones seguras y tres roles iniciales

- **Estado**: **Aprobada e Implementada (Fase 3)**
- **Decisión**: Implementar `users`, sesiones PHP seguras (`HttpOnly`, `SameSite=Lax`, `Secure` en HTTPS, `session_regenerate_id(true)`), `password_hash()`/`password_verify()`, `AuthController`, `UserController` y matriz centralizada en `config/Permissions.php` con los 3 roles aprobados:
  - `admin`
  - `employee`
  - `instructor`
- **Alcance**: No se implementa rol `member` en esta fase. Toda autorización se valida en el servidor.

---

## ADR-006 — Estrategia de transacciones e integridad en inventario y casilleros

- **Estado**: **Aprobada (implementación en módulos de Fase 4)**
- **Decisión**: Índice único parcial en `locker_assignments` (`WHERE status = 'active'`) y transacciones `BEGIN`/`FOR UPDATE`/`COMMIT`/`ROLLBACK` en casilleros y ventas/inventario de productos.

---

## ADR-007 — Pipeline DevSecOps bloqueante y limpieza de falsos positivos

- **Estado**: **Aprobada e Implementada (Fase 3)**
- **Decisión**: Eliminados `continue-on-error: true` y `|| true` en controles obligatorios de `.github/workflows/ci-cd.yml`, `security.yml` y `deploy.yml`; corregidos `php -l`, `grep` SAST, `psql -v ON_ERROR_STOP=1` con doble ejecución idempotente, suite PHPUnit y dependencia `workflow_run` de `deploy.yml`. Si falta `SNYK_TOKEN`, Snyk se omite explícitamente sin marcarse como aprobado.

---

## ADR-008 — Convención de idioma, nomenclatura y separación financiera

- **Estado**: **Aprobada**
- **Nomenclatura**: Inglés (`snake_case` SQL, `PascalCase`/`camelCase` PHP PSR-12) para código/BD; español para interfaz y documentación.
- **Separación financiera (Aprobada)**:
  - `payments`: exclusiva para pagos de membresías.
  - `member_services`: contratación y montos de servicios (Fase 4).
  - `product_sales`: ventas de productos del gimnasio (Fase 4).
  - No fusionar estas operaciones financieras dentro de `payments`.
