# Reglas Obligatorias de Desarrollo (Contrato Técnico)

Este documento constituye el **contrato técnico obligatorio** para cualquier desarrollador o agente de programación que trabaje sobre el proyecto **Gym Cliente-Servidor**. Ninguna de estas reglas puede omitirse sin aprobación expresa y actualización previa de los documentos de arquitectura.

---

## 1. Reglas de Arquitectura

- **R-ARQ-01**: Mantener estrictamente la arquitectura **Cliente-Servidor** con **PHP tradicional + MVC + SSR**.
- **R-ARQ-02**: Utilizar **Nginx como Reverse Proxy** en el **Nodo 1** (sin PHP, sin conexión a PostgreSQL, sin credenciales de BD).
- **R-ARQ-03**: Mantener **Nginx + PHP-FPM + PHP 8.x + PostgreSQL** exclusivamente en el **Nodo 2**.
- **R-ARQ-04**: **Prohibido** introducir arquitecturas SPA, migrar a React, Vue, Angular, Laravel, Symfony o Node.js sin aprobación escrita expresa.
- **R-ARQ-05**: **Prohibido** reemplazar el flujo SSR por una API REST, `fetch()`, AJAX o CORS como mecanismo principal de comunicación entre nodos.
- **R-ARQ-06**: **Prohibido** conectar el navegador o el Nodo 1 directamente a PostgreSQL.
- **R-ARQ-07**: Mantener el Front Controller centralizado en `public/index.php` con listas blancas de controladores y acciones permitidas.

---

## 2. Reglas de Código y MVC

- **R-COD-01**: Mantener la estructura de carpetas existente (`config/`, `models/`, `controllers/`, `views/`, `public/`, `database/`, `tests/`). No crear carpetas raíz fuera del estándar sin actualizar también `deploy.yml` y scripts de despliegue.
- **R-COD-02**: Respetar estrictamente la separación de responsabilidades MVC:
  - **Modelos**: solo acceso a datos (PDO/SQL) y lógica transaccional de persistencia. **Prohibido generar HTML** o leer `$_POST`/`$_GET`.
  - **Controladores**: recepción HTTP, verificación de método/rol/CSRF, validación de entradas, reglas de negocio, llamadas a modelos, PRG y carga de vistas. **Prohibido escribir SQL directo**.
  - **Vistas**: presentación HTML con salidas escapadas. **Prohibido ejecutar SQL**, instanciar modelos o contener reglas de negocio.
- **R-COD-03**: No duplicar funcionalidades ni tablas existentes (`members`, `classes`, `membership_types`, `payments`). Reutilizar modelos, layouts (`views/layouts/header.php`, `footer.php`), estilos (`style.css`) y helpers comunes.
- **R-COD-04**: Mantener compatibilidad con **PHP 8.x** y las extensiones verificadas (`pdo`, `pdo_pgsql`). No instalar dependencias externas sin justificación técnica aprobada.
- **R-COD-05**: Cumplir el estándar **PSR-12** (`phpcs`) y tipado compatible con **PHPStan nivel 5**.
- **R-COD-06**: Nombrar clases, métodos, tablas, columnas y archivos en inglés (`PascalCase` para clases y sus archivos, `camelCase` para métodos, `snake_case` para SQL), asegurando coincidencia exacta de mayúsculas/minúsculas para sistemas Linux.
- **R-COD-07**: Documentar clases, métodos públicos y reglas de negocio relevantes con PHPDoc claro y preciso.

---

## 3. Reglas de Base de Datos

- **R-BD-01**: Toda conexión a PostgreSQL debe pasar por `Database::getInstance()->getConnection()` usando **PDO**.
- **R-BD-02**: Toda consulta con parámetros debe usar **Prepared Statements** (`prepare()` + `execute()`), con `PDO::ATTR_EMULATE_PREPARES => false`.
- **R-BD-03**: Mantener integridad referencial declarativa (`PRIMARY KEY`, `FOREIGN KEY`, `NOT NULL`, `UNIQUE`, `CHECK`).
- **R-BD-04**: Utilizar transacciones explícitas (`beginTransaction()`, `commit()`, `rollBack()`) y bloqueos `FOR UPDATE` en operaciones compuestas o sensibles a concurrencia (asignación/liberación de casilleros, venta y descuento de stock).
- **R-BD-05**: Evitar duplicados mediante restricciones `UNIQUE` e índices únicos parciales (ej. `uq_locker_active_assignment`).
- **R-BD-06**: Crear índices explícitos sobre claves foráneas y columnas frecuentes de filtrado/ordenamiento.
- **R-BD-07**: Todo script SQL (`database/schema.sql` y migraciones) debe ser **100 % idempotente** (`IF NOT EXISTS`, `ON CONFLICT ... DO NOTHING`) y verificarse ejecutándolo al menos dos veces consecutivas con `psql -v ON_ERROR_STOP=1`.

---

## 4. Reglas de Seguridad

- **R-SEG-01**: Validar **siempre en el servidor** (tipos, rangos, longitudes, listas blancas, existencia de FKs). Nunca confiar en datos provenientes del navegador.
- **R-SEG-02**: Escapar **todas las salidas dinámicas** en vistas y respuestas usando `htmlspecialchars((string) $val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` (vía helper centralizado `e()`).
- **R-SEG-03**: Proteger todos los formularios `POST` con **tokens CSRF** validados en el servidor con `hash_equals()`.
- **R-SEG-04**: Prohibido realizar eliminaciones o cambios de estado mediante `GET`; toda mutación debe exigir `POST` (retornando `HTTP 405` en caso contrario) y aplicar Post/Redirect/Get (PRG).
- **R-SEG-05**: Comprobar autenticación y permisos de rol **en el servidor** en cada acción protegida.
- **R-SEG-06**: **Prohibido almacenar credenciales o secretos en el repositorio**; leer siempre desde variables de entorno.
- **R-SEG-07**: **Prohibido exponer excepciones internas** (`$e->getMessage()`, SQLSTATE, rutas físicas) al usuario final; registrar en logs del servidor y devolver mensajes controlados con códigos HTTP correctos.

---

## 5. Reglas de Desarrollo y Git

- **R-GIT-01**: Revisar siempre `git status --short` y la rama activa antes de iniciar cualquier tarea.
- **R-GIT-02**: Trabajar cada incremento o módulo en una rama dedicada (ej. `feat/modulo-servicios`, `fix/seguridad-base`, `ci/fix-devsecops`).
- **R-GIT-03**: No mezclar implementaciones de módulos distintos en una misma rama ni en un mismo cambio.
- **R-GIT-04**: No modificar funcionalidades de otros módulos sin justificación documentada y sin verificar que no haya regresiones.
- **R-GIT-05**: No sobrescribir ni revertir cambios existentes ajenos.
- **R-GIT-06**: **No realizar `git commit`, `git push` ni `git merge` sin autorización expresa.**
- **R-GIT-07**: Ejecutar las pruebas correspondientes antes de solicitar revisión o integración.

---

## 6. Reglas de DevSecOps y Calidad

- **R-CI-01**: Ejecutar las verificaciones del pipeline (sintaxis, PSR-12, PHPStan, seguridad, esquema PostgreSQL y pruebas) tras cada incremento.
- **R-CI-02**: Corregir todos los errores detectados antes de avanzar al siguiente incremento.
- **R-CI-03**: **Prohibido ocultar fallos** mediante `continue-on-error: true`, `|| true`, `@` supresor de errores o exclusiones arbitrarias.
- **R-CI-04**: **Ningún módulo se considera terminado** si sus pruebas funcionales, de base de datos y de seguridad no han sido ejecutadas y aprobadas.

---

## 7. Referencias relacionadas

- [Arquitectura Objetivo](../arquitectura/arquitectura-objetivo.md)
- [Decisiones Arquitectónicas](../arquitectura/decisiones-arquitectonicas.md)
- [Criterios de Seguridad](../seguridad/criterios-seguridad.md)
- [Criterios DevSecOps](../seguridad/criterios-devsecops.md)
- [Plan de Desarrollo](./plan-desarrollo.md)
- [Estrategia de Pruebas](./estrategia-pruebas.md)
