# Registro de Decisiones Arquitectónicas (ADR)

Este documento registra las decisiones técnicas vinculantes del proyecto y aquellas que permanecen abiertas pendientes de aprobación antes de iniciar la Fase 3.

---

## ADR-001 — Adopción de la Arquitectura A (PHP + MVC + SSR + Nginx Reverse Proxy)

- **Estado**: **Aprobada (Obligatoria)**
- **Contexto**: La auditoría de Fase 1 demostró que la aplicación real es PHP MVC con renderizado SSR completo, mientras que el despliegue de dos nodos documentado anteriormente intentaba inyectar páginas completas mediante `fetch()` y CORS desde un cliente estático, provocando errores estructurales (HTML anidado, enlaces rotos, redirecciones 302 incompatibles y ausencia total de API REST).
- **Decisión**: Adoptar **Arquitectura A**:
  - **Nodo 1**: Nginx como Reverse Proxy puro (sin PHP ni acceso a PostgreSQL).
  - **Nodo 2**: Nginx + PHP-FPM + PHP 8.x (MVC + SSR) + PostgreSQL local.
- **Consecuencias**:
  - Se reutiliza el 100 % del código MVC SSR existente sin reescribir la aplicación a SPA ni construir una API REST paralela.
  - Se eliminan los problemas de CORS, `innerHTML` y redirecciones cross-origin.
  - Los scripts `deploy-cliente.sh` y `deploy-servidor.sh` y `DESPLIEGUE_DOS_NODOS.md` deberán actualizarse en la fase de infraestructura para reflejar este diseño.

---

## ADR-002 — Conservación del Front Controller centralizado con listas blancas

- **Estado**: **Aprobada**
- **Contexto**: `public/index.php` ya funciona como Front Controller usando `?controller=&action=`, pero presenta vulnerabilidades (XSS reflejado en `$action`, invocación abierta con `method_exists()`, falta de control de método HTTP).
- **Decisión**: Conservar el esquema `?controller=<modulo>&action=<accion>` en `public/index.php` sin migrar a un router externo, reforzándolo con:
  1. Lista blanca de controladores.
  2. Lista blanca de acciones públicas por controlador y método HTTP permitido (`GET` o `POST`).
  3. Manejo global de errores (`Throwable`) con códigos HTTP estándar y sin exposición de trazas internas.
- **Consecuencias**: Bajo riesgo de regresión sobre vistas y enlaces existentes; alta claridad pedagógica y seguridad verificable.

---

## ADR-003 — Gestión del módulo incompleto de Instructores (`models/Instructor.php` y `controllers/InstructorController.php`)

- **Estado**: **Propuesta — Pendiente de aprobación explícita**
- **Contexto**: La auditoría de Fase 1 identificó que en la rama `main` existen `models/Instructor.php` y `controllers/InstructorController.php`, pero no existe la tabla `instructors` en `database/schema.sql`, no existen `views/instructors/`, no está registrado en `public/index.php` ni enlazado en `views/layouts/header.php`. Además, `classes.instructor` es actualmente `VARCHAR(100)` (texto libre).
- **Opciones evaluadas**:
  - **Opción 1 (Recomendada)**: Completar el módulo de Instructores durante el saneamiento inicial o antes del Módulo 3 (Rutinas de ejercicios): agregar tabla `instructors`, vistas CRUD, registro en el router, y añadir `instructor_id INTEGER NULL REFERENCES instructors(id) ON DELETE SET NULL` tanto en `workout_routines` como opcionalmente en `classes` (conservando la columna `classes.instructor` durante la transición para no romper operaciones existentes).
  - **Opción 2**: No implementar el módulo de Instructores; retirar el código muerto (`models/Instructor.php`, `controllers/InstructorController.php`) y usar un campo opcional `instructor_name VARCHAR(100)` o `created_by_user_id` en `workout_routines`.
- **Impacto**: Afecta directamente el diseño de `workout_routines` (Módulo 3), la integración con `classes` y el alcance de pruebas de BD/PHPStan. **No se implementará nada hasta recibir aprobación.**

---

## ADR-004 — Determinación de vigencia de membresía para Gestión de Accesos

- **Estado**: **Propuesta — Pendiente de aprobación explícita**
- **Contexto**: El modelo actual no posee columna de fecha de vencimiento en `payments` ni en `members`. Actualmente solo existen `payments.payment_date` (`DATE`) y `membership_types.duration_days` (`INTEGER`).
- **Opciones evaluadas**:
  - **Opción 1 (Recomendada — Modificación aditiva compatible)**: Agregar a `payments` las columnas `coverage_start_date DATE` y `coverage_end_date DATE` (calculadas al registrar el pago como `payment_date` y `payment_date + duration_days`, con backfill retroactivo para pagos existentes y `CHECK (coverage_end_date >= coverage_start_date)`). Esto permite renovaciones adelantadas, auditoría histórica inmutable aunque cambie `membership_types.duration_days` en el futuro, y consultas indexadas simples.
  - **Opción 2 (Cálculo derivado sin alterar `payments`)**: Calcular la vigencia dinámicamente con `MAX(p.payment_date + (mt.duration_days * INTERVAL '1 day')) >= CURRENT_DATE`. No requiere alterar `payments`, pero es frágil si cambia `duration_days` en el catálogo o si un miembro renueva antes del vencimiento.
- **Impacto**: Afecta la regla de validación del Módulo 5 (`access_logs`) y el alta de pagos en `PaymentController`. **Requiere confirmación antes de Fase 3.**

---

## ADR-005 — Política de autenticación, sesiones y roles iniciales

- **Estado**: **Aprobada en alcance — Detalle de roles pendiente de validación**
- **Contexto**: Actualmente el sistema no posee autenticación ni control de acceso. Con 6 módulos adicionales (incluyendo ventas, accesos, dietas y rutinas), el acceso anónimo es inaceptable.
- **Decisión**: Incorporar autenticación basada en **sesiones PHP seguras** (`password_hash` con bcrypt/argon2id, cookies `HttpOnly`, `SameSite=Lax`, regeneración de ID de sesión al autenticar) y tabla `users` con 3 roles iniciales:
  - `admin`: administración total del sistema, catálogos, usuarios y reportes.
  - `employee`: operación diaria de recepción (miembros, pagos, servicios, casilleros, accesos y ventas de productos).
  - `instructor`: gestión de clases, rutinas de ejercicios y planes de alimentación/dietas, con lectura de miembros asignados.
- **Nota**: La verificación de permisos se ejecutará **siempre en el servidor** (controladores/middleware), nunca solo ocultando botones en vistas.

---

## ADR-006 — Estrategia de transacciones e integridad en inventario y casilleros

- **Estado**: **Aprobada**
- **Contexto**: Dos operaciones críticas son susceptibles a condiciones de carrera:
  1. Asignar simultáneamente un mismo casillero a dos miembros.
  2. Vender productos por encima del stock disponible.
- **Decisión**:
  - En `locker_assignments`: crear un **índice único parcial en PostgreSQL** (`UNIQUE (locker_id) WHERE status = 'active'`) y actualizar `lockers.status` + `locker_assignments` dentro de una transacción PDO (`BEGIN` / `COMMIT` / `ROLLBACK`).
  - En `product_sales`: ejecutar lectura con bloqueo de fila (`SELECT stock FROM products WHERE id = :id FOR UPDATE`), validación `stock >= quantity`, descuento de stock, inserción de venta e inserción de movimiento en `product_stock_movements` dentro de una única transacción PDO.

---

## ADR-007 — Pipeline DevSecOps bloqueante y limpieza de falsos positivos

- **Estado**: **Aprobada (implementación en Fase 3+)**
- **Contexto**: Los workflows actuales silencian fallos mediante `continue-on-error: true` y `|| true`, contienen `grep` rotos y `deploy.yml` no depende del CI.
- **Decisión**: En la fase de corrección del pipeline, los controles obligatorios (sintaxis PHP verificada correctamente, PSR-12, PHPStan, pruebas de BD con `ON_ERROR_STOP=1`, validación de seguridad sin falsos positivos, auditoría de dependencias y detección de secretos) pasarán a ser **bloqueantes**, y `deploy.yml` solo generará paquetes tras la aprobación del CI.

---

## ADR-008 — Convención de idioma y nomenclatura

- **Estado**: **Aprobada**
- **Decisión**:
  - **Código, tablas, columnas, rutas internas y clases**: en **inglés**, en `snake_case` para SQL y `PascalCase`/`camelCase` para PHP (siguiendo PSR-12 y la convención ya presente en `members`, `classes`, `payments`, `MemberController`).
  - **Interfaz de usuario (etiquetas, mensajes) y documentación del proyecto**: en **español**.
  - Normalizar nombres de archivos para compatibilidad con autoloading en sistemas Linux sensibles a mayúsculas/minúsculas (ej. evitar discrepancias como `Class.php`/`ClassModel` en módulos nuevos).

---

## Resumen de decisiones pendientes de aprobación

| ID | Tema pendiente | Opciones |
| :--- | :--- | :--- |
| **ADR-003** | Destino del módulo incompleto `Instructor` | Completarlo e integrarlo con Clases/Rutinas *(recomendado)* vs. retirarlo. |
| **ADR-004** | Cálculo de vigencia de membresía en `payments` | Agregar `coverage_start_date`/`coverage_end_date` *(recomendado)* vs. cálculo derivado con `payment_date + duration_days`. |
| **ADR-005** | Confirmación de matriz de roles | Validar los 3 roles propuestos (`admin`, `employee`, `instructor`) y si se requiere rol `member` de solo lectura en fases futuras. |
| **Pendiente** | Alcance de ventas de productos y servicios | Confirmar si un pago de servicio/producto se registra independiente de `payments` (membresías) o integrado a una caja unificada. |
