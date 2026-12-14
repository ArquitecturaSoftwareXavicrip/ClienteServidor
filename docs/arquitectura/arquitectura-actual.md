# Arquitectura Actual del Proyecto (Estado Real Auditado)

> **Fuente principal**: Auditoría técnica de la Fase 1 (nota: el archivo `AUDITORIA_TECNICA_FASE1.md` no existe físicamente en el repositorio porque la Fase 1 prohibió crear archivos; este documento consolida los hechos verificados directamente sobre el código fuente en la rama `main`, commit `1adcf82`).

---

## 1. Propósito del documento

Describir con exactitud **qué está implementado hoy** en el repositorio `Proyecto-Gym`, diferenciando explícitamente entre:

1. **Código existente y verificado**.
2. **Funcionalidad documentada pero no implementada o incompleta**.
3. **Defectos confirmados que requieren corrección antes de ampliar el sistema**.

---

## 2. Arquitectura realmente implementada

### 2.1. Modelo Cliente-Servidor actual (SSR monolítico)

La aplicación real es una aplicación web **PHP monolítica con renderizado en servidor (SSR)** y persistencia en **PostgreSQL** mediante `PDO`:

- **Cliente (Navegador Web)**:
  - Renderiza páginas HTML completas enviadas por PHP.
  - Aplica estilos desde `public/assets/css/style.css`.
  - Ejecuta JavaScript Vanilla mínimo desde `public/assets/js/main.js` (autocompletado de monto por tipo de membresía, ocultamiento automático de alertas y validación básica de campos `[required]`).
  - **No utiliza `fetch()`, AJAX ni consume una API REST** en la aplicación base.
- **Servidor (PHP + PostgreSQL)**:
  - Recibe peticiones HTTP (`GET` y `POST` con `application/x-www-form-urlencoded`) en el Front Controller `public/index.php`.
  - Resuelve controlador y acción mediante query string (`?controller=<nombre>&action=<accion>`).
  - Ejecuta lógica de validación y acceso a datos con `PDO` (`pdo_pgsql`).
  - Retorna HTML completo (incluyendo `views/layouts/header.php` y `views/layouts/footer.php`) o redirecciones `HTTP 302` (`Location: /index.php?...`) aplicando Post/Redirect/Get (PRG).

### 2.2. Patrón MVC actual

| Capa | Ubicación real | Archivos existentes | Estado real |
| :--- | :--- | :--- | :--- |
| **Punto de entrada (Front Controller)** | `public/` | `public/index.php`, `public/.htaccess` | Implementado. Enruta `member`, `class`, `payment`. `.htaccess` reescribe a `index.php`, pero el router solo lee `$_GET['controller']` y `$_GET['action']`. |
| **Configuración** | `config/` | `config/database.php` | Implementado (Singleton `Database` con `PDO` y `ATTR_EMULATE_PREPARES => false`). Versionado en Git con credenciales locales (`DB_USER = 'xavicrip'`, `DB_PASS = ''`). |
| **Modelos** | `models/` | `Member.php`, `Class.php` (`ClassModel`), `Payment.php`, `Instructor.php` | `Member`, `ClassModel` y `Payment` operativos. `Instructor.php` referencia la tabla `instructors`, que **no existe** en `database/schema.sql`. |
| **Controladores** | `controllers/` | `MemberController.php`, `ClassController.php`, `PaymentController.php`, `InstructorController.php` | `Member`, `Class` y `Payment` operativos. `InstructorController` no está registrado en `public/index.php` ni posee vistas. |
| **Vistas (SSR en servidor)** | `views/` | `views/layouts/`, `views/members/`, `views/classes/`, `views/payments/` | Se ejecutan en PHP en el servidor y producen HTML completo. No existe `views/instructors/`. |
| **Base de datos** | `database/` | `database/schema.sql` | Define 4 tablas: `members`, `classes`, `membership_types`, `payments`. |

> **Aclaración importante**: Aunque los comentarios en el código original etiquetan `views/*.php` como `CLIENTE`, dichos archivos se ejecutan en el **servidor PHP**; el cliente únicamente recibe el HTML renderizado.

---

## 3. Módulos actuales y alcance verificado

| Módulo | Modelo | Controlador | Vistas | Tabla SQL | Estado verificado |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Miembros** | `models/Member.php` | `controllers/MemberController.php` | `views/members/{index,create,edit}.php` | `members` | Implementado (CRUD completo). |
| **Clases** | `models/Class.php` (`ClassModel`) | `controllers/ClassController.php` | `views/classes/{index,create,edit}.php` | `classes` | Implementado (CRUD completo; `instructor` es texto libre). |
| **Pagos** | `models/Payment.php` | `controllers/PaymentController.php` | `views/payments/{index,create}.php` | `payments`, `membership_types` | Implementado parcialmente (solo listar y crear; sin editar ni eliminar). |
| **Instructores** | `models/Instructor.php` | `controllers/InstructorController.php` | *(No existen)* | *(No existe en `schema.sql`)* | **Incompleto / código muerto**. |

---

## 4. Brechas verificadas entre documentación y código real

### 4.1. Despliegue de dos nodos (`DESPLIEGUE_DOS_NODOS.md`, `deploy-cliente.sh`, `deploy-servidor.sh`)
- La documentación actual propone un Nodo 1 estático con `index.html` + `client.js` haciendo peticiones `fetch()` cross-origin con CORS y menciona un proxy `/api/`.
- **Realidad en el código**:
  - **No existen endpoints `/api/` ni respuestas JSON ni vistas parciales sin layout.**
  - `deploy-cliente.sh` copia `assets/` fuera del `DocumentRoot` (`cliente/assets/` vs `cliente/public/`), generando errores `404`.
  - `index.html` y `client.js` declaran dos veces `const SERVER_URL`, causando un `SyntaxError` fatal en navegador.
  - `client.js` inyecta páginas HTML completas dentro de `<main id="content">` (duplicando `<header>` y `<footer>`), redirige todos los enlaces `controller=` a `action=index` y omite enviar `id` en peticiones `GET` de eliminación.
  - `deploy-servidor.sh` evalúa una variable `USE_SUDO` nunca definida y expande `$1` vacío en el `.htaccess` generado.
  - `DESPLIEGUE_DOS_NODOS.md` sugiere `listen_addresses = '*'` en PostgreSQL, contradiciendo el aislamiento del motor en el Nodo 2.

### 4.2. Seguridad
- **Implementado**: prepared statements en consultas parametrizadas con `PDO::ATTR_EMULATE_PREPARES => false` y uso parcial de `htmlspecialchars()`.
- **No implementado**: autenticación, sesiones PHP, roles/permisos, tokens CSRF, cabeceras HTTP de seguridad y soporte de variables de entorno.
- **Defectos confirmados**:
  - XSS reflejado en `public/index.php` (`die('Acción no encontrada: ' . $action)`).
  - Eliminación mediante HTTP `GET` (`action=delete`) y ausencia de verificación `POST` en `store()`/`update()`.
  - Invocación sin lista blanca de acciones (`method_exists()`).
  - Credenciales en Git (`config/database.php`) con `#config/database.php` comentado en `.gitignore`.
  - Exposición de excepciones internas (`$e->getMessage()`) con `die()` y código HTTP `200`.

### 4.3. DevSecOps y calidad
- Existen `.github/workflows/ci-cd.yml`, `security.yml` y `deploy.yml`, además de `composer.json`, `.phpcs.xml`, `phpstan.neon` y `run-pipeline.sh`.
- **Defectos confirmados**:
  - `phpcs`, `phpstan`, `composer audit`, Snyk, TruffleHog y los 3 checks `grep` de seguridad tienen `continue-on-error: true` o `|| true`.
  - `find ... -exec php -l {} \;` retorna siempre `0` aun con errores de sintaxis.
  - El `grep` de funciones peligrosas (`exec`) produce falso positivo con `$stmt->execute(`.
  - El `grep` de `"->query("` falla por interpretación de opción inválida (`-- >`).
  - `security.yml` no detecta `DB_PASS` (solo busca `password` en minúsculas).
  - No existen pruebas PHPUnit (`phpunit.xml` ni `tests/`).
  - `deploy.yml` no depende de CI/seguridad y solo sube un archivo `deploy.tar.gz` como artifact.

### 4.4. Otros hallazgos técnicos
- Inconsistencia de autoloader en `public/index.php`: `ClassModel` vive en `models/Class.php` y `Database` en `config/database.php` (minúsculas); `composer.json` declara PSR-4 `"App\\": "src/"` inexistente.
- Semilla no idempotente en `database/schema.sql` para `classes` (`ON CONFLICT DO NOTHING` sin restricción `UNIQUE`).
- Rutas absolutas (`/index.php?...`, `/assets/...`) que rompen despliegues en subdirectorios.

---

## 5. Referencias relacionadas

- [Arquitectura Objetivo](./arquitectura-objetivo.md)
- [Decisiones Arquitectónicas](./decisiones-arquitectonicas.md)
- [Comunicación entre Dos Nodos](./comunicacion-dos-nodos.md)
- [Modelo de Datos Actual](../base-datos/modelo-datos-actual.md)
- [Criterios de Seguridad](../seguridad/criterios-seguridad.md)
- [Criterios DevSecOps](../seguridad/criterios-devsecops.md)
