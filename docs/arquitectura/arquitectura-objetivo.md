# Arquitectura Objetivo del Proyecto

## 1. Decisión arquitectónica obligatoria

La arquitectura definitiva del proyecto **Gym Cliente-Servidor** es:

> **ARQUITECTURA A: PHP tradicional + MVC + SSR + Nginx Reverse Proxy.**

Esta decisión es obligatoria para todo el desarrollo de los seis módulos nuevos y para el saneamiento de los módulos existentes. **No se permite** migrar a SPA, React, Vue, Node.js, Laravel ni sustituir el flujo SSR tradicional por una API REST, salvo aprobación expresa basada en una justificación técnica verificable.

---

## 2. Principios de la arquitectura objetivo

1. **Cliente-Servidor distribuido en dos nodos**: separación física o virtual entre el Nodo 1 (punto de entrada HTTP / Reverse Proxy) y el Nodo 2 (Servidor de Aplicación PHP + PostgreSQL).
2. **Renderizado en el Servidor (SSR)**: todas las vistas HTML son generadas en PHP en el Nodo 2 y entregadas al navegador a través del Nodo 1.
3. **Patrón MVC estricto**: separación clara de responsabilidades entre Front Controller, Controladores, Modelos y Vistas.
4. **Reutilización del stack verificado**: PHP 8.x, PDO (`pdo_pgsql`), PostgreSQL 14+, HTML5, CSS3 y JavaScript Vanilla exclusivamente para mejoras menores de interfaz.
5. **Aislamiento de la base de datos**: PostgreSQL reside únicamente en el Nodo 2 y no acepta conexiones externas ni desde el navegador ni desde el Nodo 1.
6. **Seguridad y DevSecOps integrados**: autenticación por sesiones PHP, autorización basada en roles en servidor, protección CSRF, prepared statements, escape de salidas y pipeline CI/CD bloqueante.

---

## 3. Distribución de responsabilidades entre los dos nodos

### 3.1. Nodo 1 — Cliente / Reverse Proxy

- **Tecnología principal**: **Nginx** (servidor proxy inverso).
- **Responsabilidades**:
  - Recibir todas las solicitudes HTTP/HTTPS provenientes del navegador del usuario.
  - Actuar como **reverse proxy** reenviando las solicitudes hacia la IP del Nodo 2 (`proxy_pass`).
  - Conservar íntegramente métodos HTTP (`GET`, `POST`, etc.), query strings, cuerpos de formularios, cookies de sesión, encabezados relevantes y códigos de estado HTTP (`200`, `302`, `400`, `403`, `404`, `405`, `500`).
  - Inyectar encabezados estándar de proxy (`Host`, `X-Real-IP`, `X-Forwarded-For`, `X-Forwarded-Proto`).
  - Aplicar encabezados HTTP de seguridad y TLS/HTTPS cuando el entorno lo permita.
  - Comunicarse únicamente con el Nodo 2 autorizado.
- **Restricciones estrictas del Nodo 1**:
  - **No ejecuta PHP** ni alberga código fuente de controladores, modelos o vistas.
  - **No se conecta a PostgreSQL**.
  - **No almacena credenciales de base de datos**.
  - **No usa `fetch()`, AJAX ni CORS** como mecanismo de comunicación con el Nodo 2.

### 3.2. Nodo 2 — Servidor de Aplicación

- **Tecnologías**: **Nginx + PHP-FPM + PHP 8.x + PostgreSQL**.
- **Responsabilidades**:
  - Recibir exclusivamente las solicitudes HTTP reenviadas desde el Nodo 1 (o red autorizada).
  - Entregar las peticiones dinámicas a **PHP-FPM** hacia el punto de entrada `public/index.php`.
  - Ejecutar el Front Controller y validar controlador/acción mediante listas blancas.
  - Ejecutar controladores: verificar método HTTP, autenticación, autorización (rol), token CSRF y validación de entradas.
  - Aplicar reglas de negocio y coordinar transacciones cuando intervengan múltiples operaciones de datos.
  - Consultar y persistir datos en **PostgreSQL** exclusivamente mediante **PDO + Prepared Statements**.
  - Renderizar vistas HTML completas (SSR) escapando toda salida dinámica.
  - Devolver la respuesta HTTP (HTML o redirección `302` PRG) al Nodo 1.
- **Restricciones estrictas del Nodo 2**:
  - **PostgreSQL debe escuchar únicamente en loopback (`localhost` / `127.0.0.1`)** y el firewall debe bloquear el puerto `5432` desde cualquier origen externo.
  - Las carpetas `config/`, `models/`, `controllers/`, `views/` y `database/` deben quedar fuera del `DocumentRoot` (`public/`) y con acceso HTTP denegado.

---

## 4. Diagrama de arquitectura (Mermaid)

```mermaid
flowchart LR
    U["Usuario"]
    B["Navegador Web\n(HTML5, CSS3, JS Vanilla)"]

    subgraph N1["NODO 1 — Cliente / Reverse Proxy (IP Nodo 1)"]
        NX1["Nginx Reverse Proxy\n(Puerto 80 / 443)\nSin PHP ni PostgreSQL"]
    end

    subgraph N2["NODO 2 — Servidor de Aplicación (IP Nodo 2)"]
        NX2["Nginx Web Server\n(DocRoot: public/)"]
        FPM["PHP-FPM (PHP 8.x)"]
        FC["Front Controller\n(public/index.php)"]
        CTRL["Controladores MVC\n(Auth, Validación, CSRF, Reglas)"]
        MOD["Modelos MVC\n(PDO + Prepared Statements)"]
        VIEW["Vistas SSR\n(Plantillas HTML + Escape)"]
        PG[("PostgreSQL 14+\n(Solo localhost:5432)")]
    end

    U -->|"Interactúa"| B
    B -->|"1. Solicitud HTTP (GET/POST)"| NX1
    NX1 -->|"2. Proxy Pass HTTP\n(Headers + Cookies + Body)"| NX2
    NX2 -->|"3. FastCGI"| FPM
    FPM -->|"4. Despacho"| FC
    FC -->|"5. Enrutamiento con lista blanca"| CTRL
    CTRL -->|"6. Operaciones de datos"| MOD
    MOD -->|"7. SQL parametrizado (PDO)"| PG
    PG -->|"8. Resultados / Transacción"| MOD
    MOD -->|"9. Datos estructurados"| CTRL
    CTRL -->|"10. Carga vista con datos"| VIEW
    VIEW -->|"11. HTML completo"| FPM
    FPM -->|"12. Respuesta FastCGI"| NX2
    NX2 -->|"13. Respuesta HTTP (HTML / 302)"| NX1
    NX1 -->|"14. Respuesta HTTP al cliente"| B
    B -->|"Renderiza interfaz"| U
```

---

## 5. Organización interna del patrón MVC

Todos los módulos existentes y los seis nuevos deben seguir exactamente esta separación de responsabilidades:

### 5.1. Front Controller (`public/index.php`)
- Mantiene el punto de entrada único actual basado en query string: `?controller=<clave>&action=<metodo>`.
- No se introducirá un framework de enrutamiento nuevo sin justificación técnica aprobada.
- Deberá incorporar (en la fase de saneamiento):
  - **Lista blanca de controladores permitidos** (mapa explícito `clave => Clase`).
  - **Lista blanca de acciones públicas permitidas por controlador** (evitando invocar métodos privados, mágicos como `__construct` o métodos auxiliares vía `method_exists()`).
  - Captura global de `Throwable` (no solo `Exception`) con respuesta HTTP controlada y registro técnico en log.
  - Verificación centralizada o delegada de sesión/autenticación para rutas protegidas.

#### Registro proyectado de controladores (lista blanca)

| Clave `controller` | Clase Controlador | Estado |
| :--- | :--- | :--- |
| `auth` | `AuthController` | Propuesto (Fase 3 — Seguridad) |
| `member` | `MemberController` | Existente |
| `class` | `ClassController` | Existente |
| `payment` | `PaymentController` | Existente |
| `instructor` | `InstructorController` | Existente incompleto (ver ADR-003) |
| `service` | `ServiceController` | Propuesto (Módulo 1) |
| `locker` | `LockerController` | Propuesto (Módulo 2) |
| `routine` | `RoutineController` | Propuesto (Módulo 3) |
| `diet` | `DietController` | Propuesto (Módulo 4) |
| `access` | `AccessController` | Propuesto (Módulo 5) |
| `product` | `ProductController` | Propuesto (Módulo 6) |

### 5.2. Controladores (`controllers/`)
- Reciben solicitudes HTTP (`$_GET`, `$_POST`, `$_SESSION`, `$_SERVER['REQUEST_METHOD']`).
- Verifican el método HTTP (`GET` solo para lectura/formularios; `POST` obligatorio para `store`, `update`, `delete` y cambios de estado).
- Verifican autenticación, rol autorizado y token CSRF en mutaciones.
- Validan y normalizan datos de entrada en el servidor.
- Aplican reglas de negocio y coordinan modelos.
- Gestionan mensajes flash/estado y redirecciones PRG (`302 Found`).
- Cargan la vista correspondiente (`require`).
- **Prohibido**: escribir SQL directo dentro de los controladores.

### 5.3. Modelos (`models/`)
- Encapsulan exclusivamente el acceso a PostgreSQL mediante `Database::getInstance()->getConnection()`.
- Utilizan `PDO` y **Prepared Statements** en toda consulta con parámetros.
- Gestionan transacciones (`beginTransaction()`, `commit()`, `rollBack()`) cuando una operación involucra múltiples tablas o control de concurrencia (ej. venta de productos + descuento de stock, asignación de casillero).
- Retornan arrays asociativos, escalares o booleanos tipados.
- **Prohibido**: generar HTML, leer `$_POST`/`$_GET` directamente o emitir `header()`/`die()`.

### 5.4. Vistas (`views/<modulo>/` y `views/layouts/`)
- Presentan tablas, formularios, detalles y mensajes controlados de éxito/error.
- Escapan todas las salidas dinámicas mediante helper de escape (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`).
- Incluyen el campo oculto de token CSRF en todos los formularios `POST` (incluidos los botones de eliminación o cambio de estado).
- Usan JavaScript Vanilla solo para mejoras de UX (confirmaciones, autocompletado visual, filtrado visual no crítico).
- **Prohibido**: ejecutar consultas SQL, instanciar modelos o contener reglas de negocio.

---

## 6. Convenciones de rutas y despliegue compatible

- Mantener URLs relativas a la raíz de la aplicación (`/index.php?controller=...&action=...` y `/assets/...`) compatibles con Nginx `root .../public;` en el Nodo 2 y reverse proxy transparente en el Nodo 1.
- Toda redirección `Location:` emitida por el Nodo 2 debe usar rutas relativas al dominio (`/index.php?...`) para que el Nodo 1 pueda conservar el host del cliente mediante `proxy_redirect` o `Host` preservado sin exponer la IP interna del Nodo 2 al navegador.

---

## 7. Referencias relacionadas

- [Arquitectura Actual](./arquitectura-actual.md)
- [Decisiones Arquitectónicas](./decisiones-arquitectonicas.md)
- [Comunicación entre Dos Nodos](./comunicacion-dos-nodos.md)
- [Reglas Obligatorias de Desarrollo](../desarrollo/reglas-obligatorias.md)
- [Criterios de Seguridad](../seguridad/criterios-seguridad.md)
