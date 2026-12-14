# GEMINI.md — Contexto Principal del Proyecto Gym Cliente-Servidor

Este archivo constituye el punto de contexto principal para **Gemini** (y cualquier asistente técnico) en el repositorio **Proyecto-Gym**. Centraliza el marco de trabajo y enlaza a las fuentes oficiales en `docs/`.

---

## 1. Qué es el proyecto

**Proyecto-Gym** es un sistema web de gestión de gimnasio con arquitectura **Cliente-Servidor distribuida en dos nodos** y patrón **MVC**. Tras completar el saneamiento de la **Fase 3** (rama `feature/fase-3-saneamiento`), cuenta con **autenticación, RBAC (3 roles), protección CSRF/XSS/SQLi, vigencia de membresías en `payments` (ADR-004), módulo completo de Instructores (ADR-003), pipeline DevSecOps bloqueante y scripts preparados para dos nodos bajo Arquitectura A**, listo para la incorporación incremental de los **6 módulos de ampliación** en las siguientes fases.

---

## 2. Stack tecnológico verificado

- **Backend**: PHP 8.x (`>=8.0`, CI en `8.1`) con extensión `PDO` (`pdo_pgsql`) y `mbstring`, sin frameworks externos.
- **Base de datos**: PostgreSQL 14+.
- **Frontend**: HTML5, CSS3 y JavaScript Vanilla compatible con CSP estricta (sin JS inline).
- **Infraestructura de dos nodos**: Nginx (Nodo 1 Reverse Proxy) + Nginx, PHP-FPM y PostgreSQL local (Nodo 2 Servidor).
- **Calidad y DevSecOps**: GitHub Actions bloqueante, Composer (`phpcs` PSR-12, `phpstan` nivel 5, `phpunit` 9.5, `composer audit`), Snyk (condicional a `SNYK_TOKEN`) y TruffleHog.

---

## 3. Arquitectura obligatoria

El proyecto adopta obligatoriamente la **Arquitectura A: PHP tradicional + MVC + SSR + Nginx Reverse Proxy**:

- **Nodo 1 (Cliente / Reverse Proxy)**: únicamente **Nginx**, recibe peticiones HTTP del navegador y las reenvía al Nodo 2 conservando métodos, parámetros, cookies, encabezados y códigos de respuesta. No ejecuta PHP ni accede a PostgreSQL.
- **Nodo 2 (Servidor de Aplicación)**: **Nginx + PHP-FPM + PHP + PostgreSQL** (accesible exclusivamente en `localhost`). Ejecuta el Front Controller (`public/index.php`), controladores, modelos PDO y vistas HTML completas (SSR).

---

## 4. Decisiones aprobadas (ADRs vigentes)

- **ADR-001 / ADR-002**: Arquitectura A + Front Controller en `public/index.php` con listas blancas de controladores, acciones y métodos HTTP.
- **ADR-003 (Aprobada e implementada en Fase 3)**: Módulo completo de **Instructores** (`instructors`, `Instructor`, `InstructorController`, `views/instructors/*`), relacionado con `classes` (y en Fase 4 con `workout_routines`). **No se relaciona con dietas.**
- **ADR-004 (Aprobada e implementada en Fase 3)**: `payments` incluye `coverage_start_date` y `coverage_end_date` con backfill idempotente y continuidad ante renovaciones anticipadas.
- **ADR-005 (Aprobada e implementada en Fase 3)**: Tres roles iniciales (`admin`, `employee`, `instructor`) con matriz centralizada (`config/Permissions.php`) verificada en servidor. Sin rol `member` por ahora.
- **Decisión financiera (Aprobada)**: `payments` es exclusiva para membresías; `member_services` y `product_sales` se mantendrán separadas al implementar dichos módulos.

---

## 5. Los seis módulos de ampliación (pendientes de fases siguientes)

1. **Gestión de servicios**: [docs/modulos/servicios.md](./docs/modulos/servicios.md) (`services`, `member_services`).
2. **Gestión de casilleros**: [docs/modulos/casilleros.md](./docs/modulos/casilleros.md) (`lockers`, `locker_assignments` con exclusividad garantizada).
3. **Gestión de rutinas de ejercicios**: [docs/modulos/rutinas-ejercicios.md](./docs/modulos/rutinas-ejercicios.md) (`workout_routines`, `routine_exercises`).
4. **Gestión de alimentación y dietas semanales**: [docs/modulos/alimentacion-dietas.md](./docs/modulos/alimentacion-dietas.md) (`diet_plans`, `diet_meals`).
5. **Gestión de accesos**: [docs/modulos/accesos.md](./docs/modulos/accesos.md) (`access_logs` integrado con `members`, `payments` y fechas reales de cobertura).
6. **Gestión de productos del gimnasio**: [docs/modulos/productos-gym.md](./docs/modulos/productos-gym.md) (`products`, `product_sales`, `product_stock_movements` transaccional).

---

## 6. Mapa de documentación obligatoria

- **Reglas generales para agentes**: [AGENTS.md](./AGENTS.md)
- **Informes históricos**:
  - Auditoría técnica Fase 1 (histórica, no sobrescribir): [AUDITORIA_TECNICA_FASE1.md](./AUDITORIA_TECNICA_FASE1.md)
  - Informe de saneamiento Fase 3: [INFORME_SANEAMIENTO_FASE3.md](./INFORME_SANEAMIENTO_FASE3.md)
- **Arquitectura**:
  - Estado real actual: [docs/arquitectura/arquitectura-actual.md](./docs/arquitectura/arquitectura-actual.md)
  - Arquitectura definitiva: [docs/arquitectura/arquitectura-objetivo.md](./docs/arquitectura/arquitectura-objetivo.md)
  - Decisiones arquitectónicas (ADR): [docs/arquitectura/decisiones-arquitectonicas.md](./docs/arquitectura/decisiones-arquitectonicas.md)
  - Diseño de dos nodos: [docs/arquitectura/comunicacion-dos-nodos.md](./docs/arquitectura/comunicacion-dos-nodos.md)
- **Base de datos**:
  - Esquema base auditado: [docs/base-datos/modelo-datos-actual.md](./docs/base-datos/modelo-datos-actual.md)
  - Diseño propuesto completo: [docs/base-datos/modelo-datos-propuesto.md](./docs/base-datos/modelo-datos-propuesto.md)
  - Diagrama ER: [docs/base-datos/diagrama-er.md](./docs/base-datos/diagrama-er.md)
- **Seguridad y DevSecOps**:
  - Criterios de seguridad: [docs/seguridad/criterios-seguridad.md](./docs/seguridad/criterios-seguridad.md)
  - Criterios DevSecOps: [docs/seguridad/criterios-devsecops.md](./docs/seguridad/criterios-devsecops.md)
- **Desarrollo y pruebas**:
  - Contrato de reglas obligatorias: [docs/desarrollo/reglas-obligatorias.md](./docs/desarrollo/reglas-obligatorias.md)
  - Plan incremental de desarrollo: [docs/desarrollo/plan-desarrollo.md](./docs/desarrollo/plan-desarrollo.md)
  - Estrategia de pruebas: [docs/desarrollo/estrategia-pruebas.md](./docs/desarrollo/estrategia-pruebas.md)

---

## 7. Restricciones y prácticas prohibidas

### Restricciones
- Respetar el orden incremental definido en [docs/desarrollo/plan-desarrollo.md](./docs/desarrollo/plan-desarrollo.md) y no avanzar a una fase sin aprobación.
- Diferenciar siempre entre código implementado, verificado en ejecución y pendiente de verificación.
- Validar y autorizar siempre en servidor; escapar toda salida con `Security::e()`; usar transacciones en operaciones críticas.
- No ejecutar `git commit`, `git push` ni `git merge` sin autorización explícita.

### Prácticas estrictamente prohibidas
- Migrar a SPA, React, Vue, Node.js, Laravel u otro framework sin aprobación expresa.
- Usar `fetch()`, AJAX, CORS o una API REST como mecanismo principal de comunicación entre Nodo 1 y Nodo 2.
- Conectar el navegador o el Nodo 1 a PostgreSQL, o almacenar credenciales de BD en el repositorio o en el Nodo 1.
- Poner SQL en las vistas o generar HTML desde los modelos.
- Ejecutar eliminaciones o mutaciones por HTTP `GET`, omitir tokens CSRF o exponer `$e->getMessage()` al usuario.
- Ocultar errores en CI/CD con `continue-on-error: true` o `|| true` en controles obligatorios.
- Emitir recomendaciones médicas o diagnósticos nutricionales en el módulo de alimentación y dietas.
- Sobrescribir [AUDITORIA_TECNICA_FASE1.md](./AUDITORIA_TECNICA_FASE1.md).
