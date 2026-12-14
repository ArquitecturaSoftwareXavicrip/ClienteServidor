# Plan Preliminar de Desarrollo (Incrementos)

> **Estado actualizado (Post-Fase 3)**: Los **Incrementos 1, 2 y 3** (saneamiento de seguridad/auth/RBAC, vigencia de membresías ADR-004, módulo completo de Instructores ADR-003, corrección bloqueante del pipeline DevSecOps y preparación de scripts/guías de dos nodos bajo Arquitectura A) fueron **implementados en la rama `feature/fase-3-saneamiento`** y se encuentran pendientes de verificación en runtime PHP/PostgreSQL/GitHub Actions. Los **Incrementos 4 a 9** (los seis módulos principales) y el **Incremento 10** permanecen sin implementar hasta recibir aprobación.

---

## 1. Estrategia de implementación incremental

El desarrollo se organiza en **10 incrementos independientes y verificables**, cada uno en su propia rama Git, con criterios explícitos de aceptación y sin romper los módulos existentes (`members`, `classes`, `payments`).

### Análisis de dependencias técnicas y ajustes recomendados al orden
El orden propuesto de 10 pasos es sólido y se respeta íntegramente, destacando **tres dependencias técnicas críticas** que deben resolverse de forma explícita:

1. **Dependencia previa al Incremento 1 (Saneamiento de seguridad)**: incluir autenticación (`users` + sesiones seguras + roles), helper de escape `e()`, tokens CSRF, variables de entorno y router con listas blancas en el Incremento 1 asegura que **todos los módulos (4 al 9) nazcan seguros** sin tener que reescribirlos después.
2. **Dependencia previa al Incremento 6 (Módulo 3 — Rutinas de ejercicios)**: debe estar aprobada **ADR-003** sobre el módulo incompleto de Instructores (`models/Instructor.php` y `controllers/InstructorController.php`). Si se aprueba completarlo, conviene hacerlo en el Incremento 1 (o como sub-incremento 5B) antes de crear `workout_routines` y `diet_plans`.
3. **Dependencia previa al Incremento 8 (Módulo 5 — Gestión de Accesos)**: debe estar aprobada **ADR-004** sobre cómo determinar la vigencia de membresía en `payments` (`coverage_start_date`/`coverage_end_date` vs. cálculo derivado con `payment_date + duration_days`). Si se aprueba añadir columnas a `payments`, se aplicará al inicio del Incremento 8 (o en el Incremento 1) manteniendo compatibilidad total con `PaymentController`.

---

## 2. Detalle de los 10 incrementos

### Incremento 1 — Saneamiento de seguridad, configuración y base técnica
- **Objetivo**: Corregir vulnerabilidades críticas de la Fase 1 y establecer la base común para todos los módulos.
- **Alcance**:
  - Variables de entorno en `config/database.php` + `.env.example` + corrección de `.gitignore`.
  - Front Controller (`public/index.php`) con lista blanca de controladores/acciones, manejo global de `Throwable` y corrección del XSS reflejado en `$action`.
  - Helper centralizado de escape `e()` y utilidades de CSRF (`csrf_token()`, verificación `hash_equals()`).
  - Migración de `delete()` en Miembros y Clases de `GET` a `POST` + CSRF y verificación de `REQUEST_METHOD === 'POST'` en `store`/`update`.
  - Autenticación con tabla `users`, sesiones seguras y verificación de roles (`admin`, `employee`, `instructor`) en servidor.
  - Corrección de validaciones faltantes en Miembros, Clases y Pagos, corrección de semilla idempotente en `classes` y resolución de ADR-003 (Instructores).
- **Verificación independiente**: Pruebas de login/logout, RBAC (`403`), CSRF (`403`), método `GET` en `delete` (`405`), XSS bloqueado y regresión completa de Miembros, Clases y Pagos.

### Incremento 2 — Correcciones del pipeline DevSecOps
- **Objetivo**: Convertir GitHub Actions en un control real y bloqueante.
- **Alcance**:
  - Corregir `php -l`, `phpcs`, `phpstan`, `composer audit` y `phpunit` en `.github/workflows/ci-cd.yml` eliminando `continue-on-error: true` y `|| true` en controles obligatorios.
  - Corregir los `grep` rotos (`->query(`, falso positivo `exec`/`execute`, detección de secretos en `security.yml`).
  - Añadir `-v ON_ERROR_STOP=1` y doble ejecución idempotente de `database/schema.sql` en `database-tests`.
  - Configurar `phpunit.xml` y suite inicial `tests/`.
  - Vincular `deploy.yml` al éxito del CI y excluir secretos del artefacto.
  - Alinear `run-pipeline.sh`.
- **Verificación independiente**: Ejecutar la batería de pruebas negativas (PN-01 a PN-06) definida en [Criterios DevSecOps](../seguridad/criterios-devsecops.md) para confirmar bloqueo real.

### Incremento 3 — Preparación de la infraestructura de dos nodos (Arquitectura A)
- **Objetivo**: Dejar operativa y demostrable la comunicación Nodo 1 (Nginx Reverse Proxy) -> Nodo 2 (Nginx + PHP-FPM + PostgreSQL).
- **Alcance**:
  - Reemplazar la lógica SPA/CORS de `deploy-cliente.sh` por aprovisionamiento de Nginx Reverse Proxy puro hacia `IP_NODO_2`.
  - Corregir `deploy-servidor.sh` (`USE_SUDO`, configuración Nginx + PHP-FPM, PostgreSQL en `localhost`, variables de entorno, encabezados de seguridad).
  - Actualizar `DESPLIEGUE_DOS_NODOS.md` alineándolo con Arquitectura A.
- **Verificación independiente**: Validar navegación completa (incluyendo login/sesión y redirecciones PRG) desde la IP del Nodo 1, logs correlacionados en ambos nodos y bloqueo del puerto `5432` desde el Nodo 1.

### Incremento 4 — Módulo 1: Gestión de Servicios
- **Dependencias**: Incrementos 1 y 2.
- **Alcance**: Tablas `services` y `member_services`, modelos `Service` y `MemberService`, `ServiceController`, vistas en `views/services/`, registro en router y navegación, pruebas unitarias/funcionales.
- **Verificación independiente**: Casos `CP-SER-01` a `CP-SER-07` en verde + pipeline en verde.

### Incremento 5 — Módulo 2: Gestión de Casilleros
- **Dependencias**: Incrementos 1 y 2.
- **Alcance**: Tablas `lockers` y `locker_assignments` (con índice único parcial `uq_locker_active_assignment`), modelos `Locker` y `LockerAssignment` (transaccional con `FOR UPDATE`), `LockerController`, vistas en `views/lockers/`, pruebas.
- **Verificación independiente**: Casos `CP-CAS-01` a `CP-CAS-08` en verde (incluyendo rechazo ante doble asignación y estado `maintenance`).

### Incremento 6 — Módulo 3: Gestión de Rutinas de Ejercicios
- **Dependencias**: Incrementos 1, 2 y resolución de ADR-003 (Instructores).
- **Alcance**: Tablas `workout_routines` y `routine_exercises`, modelos `WorkoutRoutine` y `RoutineExercise`, `RoutineController`, vistas en `views/routines/` (con vista semanal Lunes–Domingo), pruebas.
- **Verificación independiente**: Casos `CP-RUT-01` a `CP-RUT-07` en verde.

### Incremento 7 — Módulo 4: Gestión de Alimentación y Dietas Semanales
- **Dependencias**: Incrementos 1, 2 y resolución de ADR-003 (Instructores).
- **Alcance**: Tablas `diet_plans` y `diet_meals` (con `UNIQUE (diet_plan_id, day_of_week, meal_type)`), modelos `DietPlan` y `DietMeal`, `DietController`, vistas en `views/diets/` (matriz semanal de 7 días × 5 tiempos de comida), pruebas.
- **Verificación independiente**: Casos `CP-DIE-01` a `CP-DIE-07` en verde.

### Incremento 8 — Módulo 5: Gestión de Accesos
- **Dependencias**: Incrementos 1, 2 y resolución de ADR-004 (vigencia en `payments`).
- **Alcance**: Ajuste aprobado sobre `payments` (si aplica ADR-004 Opción 1), tabla `access_logs`, modelo `AccessLog`, `AccessController`, vistas en `views/access/`, pruebas de autorización/denegación y salida.
- **Verificación independiente**: Casos `CP-ACC-01` a `CP-ACC-07` en verde.

### Incremento 9 — Módulo 6: Gestión de Productos del Gimnasio
- **Dependencias**: Incrementos 1 y 2.
- **Alcance**: Tablas `products`, `product_sales` y `product_stock_movements`, modelos `Product`, `ProductSale` (transacción `BEGIN`/`FOR UPDATE`/`COMMIT`/`ROLLBACK`) y `ProductStockMovement`, `ProductController`, vistas en `views/products/`, pruebas de concurrencia/rollback.
- **Verificación independiente**: Casos `CP-PRO-01` a `CP-PRO-07` en verde.

### Incremento 10 — Integración, pruebas completas y despliegue final en dos nodos
- **Dependencias**: Incrementos 1 al 9 completos.
- **Alcance**:
  - Pruebas de regresión de los 3 módulos originales + 6 módulos nuevos (+ Instructores si aplica).
  - Verificación completa del pipeline DevSecOps en verde.
  - Despliegue real en dos nodos (Nodo 1 Nginx Reverse Proxy + Nodo 2 Nginx/PHP-FPM/PostgreSQL) y recopilación de evidencias de comunicación, sesiones, transacciones y aislamiento de PostgreSQL.
  - Actualización final de `README.md` e instrucciones de ejecución.
- **Verificación independiente**: Checklist integral de [Estrategia de Pruebas](./estrategia-pruebas.md) aprobado al 100 %.

---

## 3. Mapa visual de dependencias entre incrementos

```mermaid
flowchart TD
    I1["1. Seguridad, Auth y Base"] --> I2["2. Pipeline DevSecOps"]
    I2 --> I3["3. Infraestructura Dos Nodos"]
    I2 --> I4["4. Módulo Servicios"]
    I2 --> I5["5. Módulo Casilleros"]
    I2 --> I6["6. Módulo Rutinas\n(Depende ADR-003)"]
    I2 --> I7["7. Módulo Dietas\n(Depende ADR-003)"]
    I2 --> I8["8. Módulo Accesos\n(Depende ADR-004)"]
    I2 --> I9["9. Módulo Productos"]
    I3 --> I10["10. Integración y Despliegue Final"]
    I4 --> I10
    I5 --> I10
    I6 --> I10
    I7 --> I10
    I8 --> I10
    I9 --> I10
```

---

## 4. Referencias relacionadas

- [Decisiones Arquitectónicas](../arquitectura/decisiones-arquitectonicas.md)
- [Estrategia de Pruebas](./estrategia-pruebas.md)
- [Criterios DevSecOps](../seguridad/criterios-devsecops.md)
- [Reglas Obligatorias de Desarrollo](./reglas-obligatorias.md)
