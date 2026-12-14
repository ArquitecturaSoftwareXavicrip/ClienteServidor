# GEMINI.md — Contexto Principal del Proyecto Gym Cliente-Servidor

Este archivo constituye el punto de contexto principal para **Gemini** (y cualquier asistente técnico) en el repositorio **Proyecto-Gym**. No duplica la documentación técnica completa; centraliza el marco de trabajo y enlaza a las fuentes oficiales en `docs/`.

---

## 1. Qué es el proyecto

**Proyecto-Gym** es un sistema web de gestión de gimnasio con arquitectura **Cliente-Servidor distribuida en dos nodos** y patrón **MVC**. Parte de una aplicación base con 3 módulos operativos (**Miembros**, **Clases**, **Pagos**) y código inconcluso de **Instructores**, y se amplía con **6 nuevos módulos**, endurecimiento de seguridad, pipeline DevSecOps bloqueante y despliegue real en dos nodos.

---

## 2. Stack tecnológico verificado

- **Backend**: PHP 8.x con extensión `PDO` (`pdo_pgsql`), sin frameworks externos.
- **Base de datos**: PostgreSQL 14+.
- **Frontend**: HTML5, CSS3 y JavaScript Vanilla (solo mejoras menores de UX).
- **Infraestructura de dos nodos**: Nginx (Nodo 1 Reverse Proxy) + Nginx, PHP-FPM y PostgreSQL (Nodo 2 Servidor).
- **Calidad y DevSecOps**: GitHub Actions, Composer (`phpcs` PSR-12, `phpstan` nivel 5, `phpunit`, `composer audit`), Snyk y TruffleHog.

---

## 3. Arquitectura obligatoria

El proyecto adopta obligatoriamente la **Arquitectura A: PHP tradicional + MVC + SSR + Nginx Reverse Proxy**:

- **Nodo 1 (Cliente / Reverse Proxy)**: únicamente **Nginx**, recibe peticiones HTTP del navegador y las reenvía al Nodo 2 conservando métodos, parámetros, cookies, encabezados y códigos de respuesta. No ejecuta PHP ni accede a PostgreSQL.
- **Nodo 2 (Servidor de Aplicación)**: **Nginx + PHP-FPM + PHP + PostgreSQL** (accesible exclusivamente en `localhost`). Ejecuta el Front Controller (`public/index.php`), controladores, modelos PDO y vistas HTML completas (SSR).

---

## 4. Los seis módulos de ampliación

1. **Gestión de servicios**: [docs/modulos/servicios.md](./docs/modulos/servicios.md) (`services`, `member_services`).
2. **Gestión de casilleros**: [docs/modulos/casilleros.md](./docs/modulos/casilleros.md) (`lockers`, `locker_assignments` con exclusividad garantizada).
3. **Gestión de rutinas de ejercicios**: [docs/modulos/rutinas-ejercicios.md](./docs/modulos/rutinas-ejercicios.md) (`workout_routines`, `routine_exercises`).
4. **Gestión de alimentación y dietas semanales**: [docs/modulos/alimentacion-dietas.md](./docs/modulos/alimentacion-dietas.md) (`diet_plans`, `diet_meals`).
5. **Gestión de accesos**: [docs/modulos/accesos.md](./docs/modulos/accesos.md) (`access_logs` integrado con `members`, `payments` y `membership_types`).
6. **Gestión de productos del gimnasio**: [docs/modulos/productos-gym.md](./docs/modulos/productos-gym.md) (`products`, `product_sales`, `product_stock_movements` transaccional).

---

## 5. Mapa de documentación obligatoria

- **Reglas generales para agentes**: [AGENTS.md](./AGENTS.md)
- **Arquitectura**:
  - Estado real auditado: [docs/arquitectura/arquitectura-actual.md](./docs/arquitectura/arquitectura-actual.md)
  - Arquitectura definitiva: [docs/arquitectura/arquitectura-objetivo.md](./docs/arquitectura/arquitectura-objetivo.md)
  - Decisiones y temas pendientes (ADR): [docs/arquitectura/decisiones-arquitectonicas.md](./docs/arquitectura/decisiones-arquitectonicas.md)
  - Diseño de dos nodos: [docs/arquitectura/comunicacion-dos-nodos.md](./docs/arquitectura/comunicacion-dos-nodos.md)
- **Base de datos**:
  - Esquema actual: [docs/base-datos/modelo-datos-actual.md](./docs/base-datos/modelo-datos-actual.md)
  - Diseño propuesto: [docs/base-datos/modelo-datos-propuesto.md](./docs/base-datos/modelo-datos-propuesto.md)
  - Diagrama ER: [docs/base-datos/diagrama-er.md](./docs/base-datos/diagrama-er.md)
- **Seguridad y DevSecOps**:
  - Criterios de seguridad: [docs/seguridad/criterios-seguridad.md](./docs/seguridad/criterios-seguridad.md)
  - Criterios DevSecOps: [docs/seguridad/criterios-devsecops.md](./docs/seguridad/criterios-devsecops.md)
- **Desarrollo y pruebas**:
  - Contrato de reglas obligatorias: [docs/desarrollo/reglas-obligatorias.md](./docs/desarrollo/reglas-obligatorias.md)
  - Plan incremental de desarrollo: [docs/desarrollo/plan-desarrollo.md](./docs/desarrollo/plan-desarrollo.md)
  - Estrategia de pruebas: [docs/desarrollo/estrategia-pruebas.md](./docs/desarrollo/estrategia-pruebas.md)

---

## 6. Restricciones y prácticas prohibidas

### Restricciones
- Respetar el orden incremental definido en [docs/desarrollo/plan-desarrollo.md](./docs/desarrollo/plan-desarrollo.md) y no avanzar a una fase sin aprobación.
- Diferenciar siempre entre código implementado, funcionalidad documentada y propuestas pendientes.
- Validar y autorizar siempre en servidor; escapar toda salida HTML; usar transacciones en operaciones críticas.
- No ejecutar `git commit`, `git push` ni `git merge` sin autorización explícita.

### Prácticas estrictamente prohibidas
- Migrar a SPA, React, Vue, Node.js, Laravel u otro framework sin aprobación expresa.
- Usar `fetch()`, AJAX, CORS o una API REST como mecanismo principal de comunicación entre Nodo 1 y Nodo 2.
- Conectar el navegador o el Nodo 1 a PostgreSQL, o almacenar credenciales de BD en el repositorio o en el Nodo 1.
- Poner SQL en las vistas o generar HTML desde los modelos.
- Ejecutar eliminaciones o mutaciones por HTTP `GET`, omitir tokens CSRF o exponer `$e->getMessage()` al usuario.
- Ocultar errores en CI/CD con `continue-on-error: true` o `|| true` en controles obligatorios.
- Emitir recomendaciones médicas o diagnósticos nutricionales en el módulo de alimentación y dietas.

---

## 7. Cómo trabajar antes de modificar código

1. Seguir el checklist completo de [AGENTS.md](./AGENTS.md) (lectura de contexto, arquitectura, ADRs y reglas).
2. Verificar la rama actual y `git status --short` antes de tocar cualquier archivo.
3. Inspeccionar los archivos reales implicados y comprobar que no existen decisiones abiertas (`ADR-003`, `ADR-004`, etc.) que bloqueen la tarea.
4. Implementar únicamente el alcance del incremento asignado, respetando PSR-12, PHPStan nivel 5 y las reglas de seguridad.
5. Ejecutar las pruebas correspondientes según [docs/desarrollo/estrategia-pruebas.md](./docs/desarrollo/estrategia-pruebas.md) antes de reportar la tarea como completada.
