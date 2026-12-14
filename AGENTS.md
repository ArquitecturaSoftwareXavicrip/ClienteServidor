# AGENTS.md — Instrucciones Obligatorias para Agentes de Programación

Este archivo define el protocolo obligatorio que **cualquier agente de programación** debe seguir antes y durante cualquier tarea en el repositorio **Proyecto-Gym**.

---

## 1. Protocolo obligatorio antes de modificar código

Antes de crear, editar o eliminar cualquier archivo de código o configuración, el agente **debe obligatoriamente**:

1. Leer [GEMINI.md](./GEMINI.md).
2. Leer [docs/arquitectura/arquitectura-objetivo.md](./docs/arquitectura/arquitectura-objetivo.md).
3. Leer [docs/arquitectura/decisiones-arquitectonicas.md](./docs/arquitectura/decisiones-arquitectonicas.md).
4. Leer [docs/desarrollo/reglas-obligatorias.md](./docs/desarrollo/reglas-obligatorias.md).
5. Revisar el estado actual de Git (`git branch --show-current` y `git status --short`) y no sobrescribir cambios existentes ni ajenos.
6. Revisar los archivos del proyecto relacionados con la tarea asignada (código real, esquema SQL, vistas y documentación específica del módulo).
7. Comprobar que los cambios planeados respetan la arquitectura definida y no contradicen ninguna decisión aprobada.

---

## 2. Arquitectura y alcance innegociables

- **Arquitectura obligatoria**: **Arquitectura A — PHP tradicional + MVC + SSR + Nginx Reverse Proxy**.
  - **Nodo 1**: Nginx como Reverse Proxy (sin PHP, sin PostgreSQL, sin credenciales de BD).
  - **Nodo 2**: Nginx + PHP-FPM + PHP 8.x + PostgreSQL accesible exclusivamente de forma local (`localhost`).
- **No asumir implementación**: diferenciar siempre entre lo que ya existe en el código ([docs/arquitectura/arquitectura-actual.md](./docs/arquitectura/arquitectura-actual.md)) y lo que está diseñado para implementarse ([docs/desarrollo/plan-desarrollo.md](./docs/desarrollo/plan-desarrollo.md)).
- **No inventar requisitos ni resolver unilateralmente ADRs pendientes**: si una tarea depende de una decisión abierta en [docs/arquitectura/decisiones-arquitectonicas.md](./docs/arquitectura/decisiones-arquitectonicas.md) (ej. `ADR-003` Instructores o `ADR-004` Vigencia de pagos), detenerse y solicitar confirmación.

---

## 3. Reglas generales de trabajo

### Código y MVC
- Mantener la separación estricta: Modelos (solo PDO/PostgreSQL, sin HTML), Controladores (HTTP, validación, auth/RBAC, CSRF, reglas de negocio, PRG), Vistas (HTML con salidas escapadas, sin SQL ni lógica de negocio).
- Conservar el Front Controller en `public/index.php` con listas blancas de controladores y acciones.
- Respetar **PSR-12**, compatibilidad con **PHP 8.x** y tipado apto para **PHPStan nivel 5**.
- Reutilizar `members`, `classes`, `membership_types`, `payments` y los layouts existentes sin duplicar funcionalidades.

### Base de datos
- Usar siempre **PDO + Prepared Statements** (`ATTR_EMULATE_PREPARES => false`).
- Usar transacciones (`BEGIN` / `COMMIT` / `ROLLBACK`) y bloqueos `FOR UPDATE` en operaciones críticas (casilleros y ventas/inventario).
- Mantener scripts SQL **idempotentes** verificados con `psql -v ON_ERROR_STOP=1`.

### Seguridad
- Validar siempre en servidor, escapar toda salida dinámica con `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`, proteger formularios `POST` con CSRF y comprobar roles en servidor.
- **Prohibido** usar `GET` para eliminaciones o cambios de estado, guardar secretos en Git o mostrar excepciones internas (`$e->getMessage()`) al usuario.
- Consultar detalle completo en [docs/seguridad/criterios-seguridad.md](./docs/seguridad/criterios-seguridad.md).

### Git y DevSecOps
- Trabajar cada incremento/módulo en una rama específica sin mezclar módulos distintos.
- **No ejecutar `git commit`, `git push` ni `git merge` sin autorización expresa del usuario.**
- Ejecutar validaciones y pruebas ([docs/desarrollo/estrategia-pruebas.md](./docs/desarrollo/estrategia-pruebas.md)) antes de dar un incremento por terminado.
- **Prohibido** ocultar fallos en CI con `continue-on-error: true` o `|| true` en controles obligatorios ([docs/seguridad/criterios-devsecops.md](./docs/seguridad/criterios-devsecops.md)).

---

## 4. Prohibiciones absolutas

- Migrar a SPA, React, Vue, Angular, Laravel, Symfony o Node.js sin aprobación expresa.
- Sustituir SSR por `fetch()`, AJAX, CORS o una API REST entre Nodo 1 y Nodo 2.
- Conectar el navegador o el Nodo 1 directamente a PostgreSQL.
- Exponer PostgreSQL a la red externa (`listen_addresses = '*'`).
- Incluir recomendaciones médicas o diagnósticos nutricionales en el módulo de dietas.
- Declarar como implementado algo que solo figura en la documentación.
