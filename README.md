# Sistema de Gestión de Gimnasio - Arquitectura Cliente-Servidor con MVC

[![CI/CD Pipeline](https://github.com/Camello15/ClienteServidor/actions/workflows/ci-cd.yml/badge.svg)](https://github.com/Camello15/ClienteServidor/actions/workflows/ci-cd.yml)
[![Security Scan](https://github.com/Camello15/ClienteServidor/actions/workflows/security.yml/badge.svg)](https://github.com/Camello15/ClienteServidor/actions/workflows/security.yml)

## 📋 Descripción

Aplicación web PHP que demuestra la arquitectura **Cliente-Servidor** utilizando el patrón **MVC** (Modelo-Vista-Controlador). El sistema permite gestionar miembros, clases y pagos de un gimnasio.

**Incluye pipeline completo de DevSecOps con GitHub Actions** para garantizar calidad de código, seguridad y despliegue automatizado.

### 🆕 Entrega del taller: "Gestionar alimentación – Dieta semanal"

| Qué se agregó | Dónde verlo |
|---------------|-------------|
| Módulo CRUD de dietas semanales (plan por miembro + comidas de 7 días × 5 tipos) | [Módulo de dieta](#-módulo-gestionar-alimentación--dieta-semanal) |
| Validación y lógica de negocio solo en el SERVIDOR, CSRF, prepared statements | [Seguridad del módulo](#seguridad) |
| Despliegue en **dos nodos con IPs distintas** (cliente 172.28.0.10, servidor 172.28.0.20) | [Dos nodos con Docker](#-dos-nodos-en-una-sola-pc-docker) |
| Credenciales por variables de entorno (`getenv`) en vez de constantes en el código | [Instalación](#2-configurar-la-base-de-datos) |
| Pipeline DevSecOps actualizado (6 tablas, PHPStan funcionando en el CI) | [DevSecOps](#-devsecops) |

## 🏗️ Arquitectura

### Cliente-Servidor

- **CLIENTE**: Navegador web (HTML, CSS, JavaScript)
  - Presenta la interfaz de usuario
  - Captura datos del usuario
  - Envía peticiones HTTP al servidor
  - Recibe y muestra respuestas

- **SERVIDOR**: PHP + PostgreSQL
  - Procesa peticiones HTTP
  - Ejecuta lógica de negocio
  - Accede a la base de datos
  - Genera respuestas HTML

### Patrón MVC

- **Modelo (Models)**: Acceso a datos (base de datos)
- **Vista (Views)**: Presentación (HTML)
- **Controlador (Controllers)**: Lógica de negocio y coordinación

## 📁 Estructura del Proyecto

```
ClienteServidor/
├── config/
│   └── database.php          # Configuración de conexión PostgreSQL
├── models/                    # Modelos - Acceso a datos
│   ├── Member.php
│   ├── Class.php
│   ├── Payment.php
│   ├── DietPlan.php          # Plan de dieta semanal
│   └── DietMeal.php          # Comidas del plan (día x tipo)
├── controllers/               # Controladores - Lógica de negocio
│   ├── MemberController.php
│   ├── ClassController.php
│   ├── PaymentController.php
│   ├── DietController.php    # Alimentación - Dieta semanal
│   └── DiagnosticController.php  # Diagnóstico de nodos (IPs)
├── views/                     # Vistas - Interfaz de usuario
│   ├── members/
│   ├── classes/
│   ├── payments/
│   ├── diets/                # index, create, edit, show, _form
│   ├── diagnostic/
│   └── layouts/
├── public/                    # Punto de entrada público
│   ├── index.php             # Router principal
│   └── assets/
│       ├── css/
│       │   └── style.css
│       └── js/
│           └── main.js
├── database/
│   └── schema.sql            # Script de creación de base de datos
├── docker/                   # Dockerfiles y nginx.conf de los dos nodos
├── docker-compose.yml        # Simulación Cliente-Servidor en dos nodos
├── GUIA_ESTUDIANTE.md        # Guía paso a paso para estudiantes
└── README.md                 # Este archivo
```

## 🚀 Requisitos Previos

### Todos los Sistemas Operativos
- PHP 7.4 o superior
- PostgreSQL 12 o superior
- Extensión PDO de PHP habilitada

### Específico por Sistema
- **Linux/macOS**: Servidor web (Apache/Nginx) o PHP built-in server
- **Windows**: XAMPP, WAMP, o PHP built-in server

## 📦 Instalación

### 1. Clonar o descargar el proyecto

```bash
cd ClienteServidor
```

### 2. Configurar la base de datos

`config/database.php` **no guarda credenciales**: las lee de variables de entorno con `getenv()`.
Si una variable no existe, se usa el valor por defecto:

| Variable | Por defecto | Descripción |
|----------|-------------|-------------|
| `DB_HOST` | `localhost` | Servidor PostgreSQL |
| `DB_PORT` | `5432` | Puerto |
| `DB_NAME` | `gimnasio_db` | Base de datos |
| `DB_USER` | `postgres` | Usuario |
| `DB_PASS` | *(vacía)* | Contraseña |

```bash
# Linux/macOS: defínalas en la misma terminal donde levanta el servidor PHP
export DB_USER=postgres
export DB_PASS='tu_contraseña'
./run.sh
```

En Windows use `set DB_PASS=tu_contraseña` (CMD) o `$env:DB_PASS="tu_contraseña"` (PowerShell)
antes de `php -S`. Con Docker no necesita nada de esto (ver [Dos nodos con Docker](#-dos-nodos-en-una-sola-pc-docker)).

### 3. Crear la base de datos

```bash
# Conectar a PostgreSQL
psql -U postgres

# Crear la base de datos
CREATE DATABASE gimnasio_db;

# Salir de psql
\q

# Ejecutar el script SQL
psql -U postgres -d gimnasio_db -f database/schema.sql
```

### 4. Configurar el servidor web

#### Opción A: Usar el script run.sh (Linux/macOS)

```bash
# Desde la raíz del proyecto
./run.sh
```

El script verifica automáticamente los requisitos e inicia el servidor.

#### Opción B: Servidor PHP built-in (Todos los sistemas)

**Linux/macOS:**
```bash
cd public
php -S localhost:8000
```

**Windows (PowerShell o CMD):**
```cmd
cd public
php -S localhost:8000
```

**Windows (XAMPP/WAMP):**
1. Copia el proyecto a `C:\xampp\htdocs\gimnasio` (o `C:\wamp64\www\gimnasio`)
2. Accede a: `http://localhost/gimnasio/public/index.php`

Accede a: `http://localhost:8000/index.php`

#### Opción B: Apache/Nginx (producción)

Configura el DocumentRoot de tu servidor web apuntando a la carpeta `public/`.

**Ejemplo para Apache (.htaccess en public/):**

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]
```

## 🎯 Funcionalidades

### Gestión de Miembros
- Listar todos los miembros
- Crear nuevo miembro
- Editar miembro existente
- Eliminar miembro
- Validación de email único

### Gestión de Clases
- Listar todas las clases
- Crear nueva clase
- Editar clase existente
- Eliminar clase
- Información de horarios e instructores

### Gestión de Pagos
- Listar todos los pagos
- Registrar nuevo pago
- Relación con miembros y tipos de membresía
- Historial de pagos

### Gestionar Alimentación - Dieta Semanal
- Listar, crear, ver, editar y eliminar planes de dieta semanales por miembro
- Vista semanal: tabla de 7 días × 5 tipos de comida, con totales por día
- Ver la sección [Módulo: Gestionar alimentación](#-módulo-gestionar-alimentación--dieta-semanal)

## 🔄 Flujo de Comunicación Cliente-Servidor

```
1. CLIENTE (Navegador)
   ↓ Envía petición HTTP (GET/POST)
   
2. SERVIDOR (public/index.php - Router)
   ↓ Interpreta URL y delega
   
3. CONTROLADOR (ej: MemberController)
   ↓ Procesa lógica y valida
   
4. MODELO (ej: Member)
   ↓ Ejecuta consultas SQL
   
5. BASE DE DATOS (PostgreSQL)
   ↓ Retorna resultados
   
6. MODELO → CONTROLADOR → VISTA
   ↓ Genera HTML
   
7. SERVIDOR → CLIENTE
   ↓ Envía respuesta HTML
   
8. CLIENTE (Navegador)
   ↓ Renderiza la página
```

## 🥗 Módulo: Gestionar alimentación – Dieta semanal

Permite asignar a cada **miembro** un **plan de alimentación semanal**: nombre del plan, objetivo
(bajar de peso / ganar masa muscular / mantenimiento), lunes de inicio de la semana, calorías
diarias objetivo y notas. Cada plan tiene **comidas por día** (lunes a domingo) y **por tipo**
(desayuno, media mañana, almuerzo, merienda, cena), con descripción y calorías aproximadas.

| Lista de planes | Vista semanal con totales calculados en el servidor |
|-----------------|-----------------------------------------------------|
| ![Lista de planes](docs/capturas/dieta-lista.png) | ![Vista semanal](docs/capturas/dieta-semana.png) |

### Flujo de una petición entre los dos nodos (crear un plan)

```mermaid
sequenceDiagram
    autonumber
    actor U as Usuario (navegador)
    participant C as NODO 1 CLIENTE<br/>Nginx 172.28.0.10
    participant R as NODO 2 SERVIDOR<br/>public/index.php (router)
    participant DC as DietController
    participant M as DietPlan / DietMeal
    participant DB as PostgreSQL<br/>127.0.0.1 (nodo 2)

    U->>C: POST /index.php?controller=diet&action=store
    C->>R: Reenvía la petición por HTTP (proxy inverso)
    R->>DC: store()
    DC->>DC: Verifica POST + token CSRF y valida los datos
    alt Datos con errores
        DC-->>C: HTML del formulario con errores (create.php)
        C-->>U: Respuesta HTML
    else Datos válidos
        DC->>M: create(plan, comidas)
        M->>DB: BEGIN, INSERT plan + comidas (prepared statements), COMMIT
        DB-->>M: id del plan
        DC-->>C: 302 Location: /index.php?controller=diet&action=show&id=N
        C-->>U: 302 (redirección, patrón PRG)
        U->>C: GET show&id=N
        C->>R: Reenvía por HTTP
        R->>DC: show(): calcula totales por día vs meta
        DC-->>C: HTML de la vista semanal (show.php)
        C-->>U: Respuesta HTML
    end
```

### Rutas (todas pasan por `public/index.php`)

| Método | URL | Acción |
|--------|-----|--------|
| GET  | `?controller=diet&action=index` | Lista de planes |
| GET  | `?controller=diet&action=show&id=N` | Vista semanal (7 días × tipos de comida) con totales |
| GET  | `?controller=diet&action=create` | Formulario de nuevo plan |
| POST | `?controller=diet&action=store` | Crea el plan y sus comidas |
| GET  | `?controller=diet&action=edit&id=N` | Formulario de edición |
| POST | `?controller=diet&action=update` | Actualiza el plan y reemplaza sus comidas |
| POST | `?controller=diet&action=delete` | Elimina el plan (las comidas, en cascada) |

### Cómo respeta Cliente-Servidor + MVC

- **CLIENTE** (`views/diets/*`): solo HTML/CSS. Muestra los datos y envía formularios. No calcula
  ni valida nada (la validación HTML5 es solo para comodidad del usuario).
- **SERVIDOR – Controlador** (`DietController`): valida todo (miembro existente, campos obligatorios,
  objetivo válido, semana que inicia en **lunes**, calorías ≥ 0, día y tipo de comida válidos, un plan
  por miembro y semana), calcula los **totales de calorías por día** y su estado frente a la meta
  (±10 %), y vuelve a mostrar el formulario con los errores, igual que `PaymentController`.
- **SERVIDOR – Modelos** (`DietPlan`, `DietMeal`): acceso a datos con *prepared statements* y
  parámetros nombrados; crear/editar se hace en **una transacción** (plan + comidas).
- **Base de datos** (`database/schema.sql`): tablas `diet_plans` y `diet_meals`, con FKs
  `ON DELETE CASCADE`, `CHECK` de objetivo, día, tipo, lunes y calorías, y `UNIQUE` por miembro/semana
  y por casilla. Incluye un plan de ejemplo.

### Seguridad

- `store`, `update` y `delete` **solo aceptan POST** con **token CSRF** guardado en la sesión
  (`hash_equals`). Eliminar es un formulario POST, no un enlace GET.
- IDs y números se validan con `filter_var(..., FILTER_VALIDATE_INT)`; toda salida usa `htmlspecialchars()`.
- Las redirecciones usan rutas relativas al host (`Location: /index.php?...`), así que funcionan
  igual si se entra por el proxy del nodo cliente o directamente al nodo servidor.

## 🐳 Dos nodos en una sola PC (Docker)

```
Navegador ─► localhost:8080 ─► NODO 1 CLIENTE 172.28.0.10 (Nginx: /assets + proxy inverso)
                                        │ HTTP
                                        ▼
                                  NODO 2 SERVIDOR 172.28.0.20
                                    ├─ servidor-web: Apache + PHP (MVC)
                                    └─ servidor-bd:  PostgreSQL (127.0.0.1:5432, misma IP)
```

```bash
cp .env.example .env            # y cambie DB_PASS
docker compose up -d --build
```

- Módulo de dieta: http://localhost:8080/index.php?controller=diet&action=index
- Diagnóstico de nodos (muestra `SERVER_ADDR` = 172.28.0.20 y `REMOTE_ADDR` = 172.28.0.10):
  http://localhost:8080/index.php?controller=diagnostic&action=index (solo con `APP_DIAGNOSTICS=on`)
- Detener: `docker compose down` (agregue `-v` para borrar también los datos de la BD).

![Diagnóstico de nodos](docs/capturas/diagnostico-nodos.png)

`config/database.php` lee `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASS` con `getenv()`
(por defecto: `localhost`, `5432`, `gimnasio_db`, `postgres`, vacío). Para apuntar a una BD en otro
nodo basta cambiar esas variables de entorno, sin tocar el código.

> El `schema.sql` se aplica solo cuando el volumen de la BD está vacío. Si cambia el esquema, ejecute
> `docker compose down -v` y vuelva a levantar.

## 🛠️ Tecnologías Utilizadas

- **Backend**: PHP 7.4+
- **Base de Datos**: PostgreSQL
- **Frontend**: HTML5, CSS3, JavaScript (Vanilla)
- **Patrón**: MVC (Modelo-Vista-Controlador)
- **Arquitectura**: Cliente-Servidor

## 📚 Guía para Estudiantes

Consulta `GUIA_ESTUDIANTE.md` para:
- Explicación detallada de la arquitectura Cliente-Servidor
- Explicación del patrón MVC
- Paso a paso para agregar nueva funcionalidad (ejemplo: Gestión de Instructores)
- Código completo para cada paso
- Ejercicios prácticos

## 🪟 Instalación en Windows

Si estás usando Windows, consulta `INSTALACION_WINDOWS.md` para:
- Instalación paso a paso de PHP y PostgreSQL
- Configuración con XAMPP/WAMP
- Solución de problemas comunes en Windows
- Instrucciones específicas para Windows

## 🔒 DevSecOps

El proyecto incluye un pipeline completo de DevSecOps con GitHub Actions:

- ✅ **Análisis de código**: PHP_CodeSniffer y PHPStan
- ✅ **Análisis de seguridad**: Búsqueda de vulnerabilidades y secretos
- ✅ **Pruebas de base de datos**: Validación automática del schema
- ✅ **Build automatizado**: Validación y generación de reportes
- ✅ **Deploy**: Pipeline de despliegue automatizado

Consulta `DEVSECOPS.md` para más detalles sobre el pipeline CI/CD.

### Resultados actuales y advertencias conocidas

Todos los jobs terminan en verde ([ver ejecuciones](https://github.com/Camello15/ClienteServidor/actions)).
Algunos pasos usan `continue-on-error` y muestran ⚠️; estas son las causas, ya revisadas:

| Paso | Qué muestra | Explicación |
|------|-------------|-------------|
| Database Schema Validation | ✅ 6 tablas, estructura de `diet_plans` y `diet_meals` | Verifica el schema nuevo |
| PHPStan (nivel 5) | ✅ `[OK] No errors` | Se quitaron opciones deprecadas de `phpstan.neon`; antes PHPStan 2.x no arrancaba |
| Funciones peligrosas | ⚠️ **falso positivo** | El grep busca `exec` y coincide con `->execute()` de PDO, que es justamente el *prepared statement* seguro. No hay `eval`, `exec()`, `system`, `shell_exec` ni `passthru` |
| Sanitización de salidas | ⚠️ solo en vistas anteriores | `views/diets/`, `views/diagnostic/` y `views/layouts/` usan `htmlspecialchars()` en toda salida |
| PHP_CodeSniffer (PSR-12) | ⚠️ | El código del módulo cumple PSR-12 salvo 2 reglas que todo el proyecto comparte por diseño: clases sin `namespace` (el router las instancia por nombre corto) y `require_once` en el mismo archivo que la clase |

## 🖥️ Despliegue en Dos Nodos

El proyecto puede desplegarse en dos nodos separados para demostrar claramente la arquitectura Cliente-Servidor:

- **NODO 1 (Cliente)**: Servidor web con HTML/CSS/JavaScript
- **NODO 2 (Servidor)**: PHP-FPM + PostgreSQL con la aplicación

Consulta `DESPLIEGUE_DOS_NODOS.md` para instrucciones completas de configuración y despliegue.

## 🔒 Seguridad

- **Prepared Statements**: Previene SQL injection
- **Validación en Servidor**: Siempre validar datos en el servidor
- **Sanitización**: Uso de `htmlspecialchars()` para prevenir XSS
- **Validación de Email**: Verificación de formato y unicidad

## 📝 Notas de Desarrollo

- El código está comentado para facilitar el aprendizaje
- Los comentarios indican claramente qué parte es CLIENTE y qué parte es SERVIDOR
- Se sigue el patrón MVC estricto
- La validación se realiza tanto en cliente (UX) como en servidor (seguridad)

## 🐛 Solución de Problemas

### Error de conexión a la base de datos
- **Linux/macOS**: Verifica que PostgreSQL esté ejecutándose (`pg_isready`)
- **Windows**: Verifica el servicio PostgreSQL en "Services" (`services.msc`)
- Confirma las variables de entorno `DB_HOST`, `DB_USER`, `DB_PASS`... (las lee `config/database.php`)
- Asegúrate de que la base de datos `gimnasio_db` exista
- **Windows**: Verifica que la extensión `pdo_pgsql` esté habilitada en `php.ini`

### Página en blanco
- Verifica los logs de PHP
- Asegúrate de que todas las rutas sean correctas
- Verifica permisos de archivos

### Estilos no se cargan
- Verifica que la ruta `/assets/css/style.css` sea accesible
- Confirma la configuración del servidor web
- **Windows**: Verifica que los archivos estén en la ruta correcta (rutas con barras `/` o `\`)

## 📄 Licencia

Este proyecto es educativo y está diseñado para fines de enseñanza.

## 👥 Autor

- Proyecto base: @xavicrip
- Módulo "Gestionar alimentación – Dieta semanal" y despliegue en dos nodos con Docker: @Camello15
---

**Para más información, consulta `GUIA_ESTUDIANTE.md`**

