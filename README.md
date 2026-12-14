# Sistema de Gestión de Gimnasio - Arquitectura Cliente-Servidor con MVC

[![CI/CD Pipeline](https://github.com/Kevrc/ClienteServidor/actions/workflows/ci-cd.yml/badge.svg)](https://github.com/Kevrc/ClienteServidor/actions/workflows/ci-cd.yml)
[![Security Scan](https://github.com/Kevrc/ClienteServidor/actions/workflows/security.yml/badge.svg)](https://github.com/Kevrc/ClienteServidor/actions/workflows/security.yml)

## 📋 Descripción

Aplicación web PHP que demuestra la arquitectura **Cliente-Servidor** utilizando el patrón **MVC** (Modelo-Vista-Controlador). El sistema permite gestionar miembros, clases y pagos de un gimnasio.

**Incluye pipeline completo de DevSecOps con GitHub Actions** para garantizar calidad de código, seguridad y despliegue automatizado.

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
│   └── Payment.php
├── controllers/               # Controladores - Lógica de negocio
│   ├── MemberController.php
│   ├── ClassController.php
│   └── PaymentController.php
├── views/                     # Vistas - Interfaz de usuario
│   ├── members/
│   ├── classes/
│   ├── payments/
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

Edita `config/database.php` con tus credenciales de PostgreSQL:

```php
private const DB_HOST = 'localhost';
private const DB_NAME = 'gimnasio_db';
private const DB_USER = 'postgres';
private const DB_PASS = 'tu_contraseña';
private const DB_PORT = '5432';
```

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

## Contrato HTTP (CS-002)

Un solo protocolo: **HTTP con formularios HTML**, servido por el SERVIDOR (cliente delgado, CS-001).
No hay API REST ni CORS: el navegador solo habla con el nodo CLIENTE, que reenvía todo al SERVIDOR.

- Formato de ruta: `GET|POST /index.php?controller=<controlador>&action=<acción>`.
- **GET solo lee** (listas, formularios, detalle). **POST cambia datos** y exige el campo `csrf`
  (token *double-submit* firmado, igual al de la cookie `csrf`). Un POST sin token o un GET a una
  acción de cambio responde **403**.
- Toda ruta salvo `auth` exige la cookie `auth` (token firmado, 8 h) y que el rol tenga permiso
  (`config/Permissions.php`); si no hay sesión: **302** a `auth/login`; sin permiso: **403**.
- Respuestas: **200** HTML · **302** tras un cambio correcto (patrón POST-Redirect-GET) ·
  **403** sin permiso o sin CSRF · **404** controlador o acción inexistente · **500/503** error del
  SERVIDOR o de la base, con mensaje genérico y código de seguimiento.
- Cabeceras de respuesta: `X-Request-ID` (correlación, ADR-09) y `X-Servidor` (réplica que respondió, CS-004).
- `GET /health.php`: 200 si la réplica y la base funcionan, 503 si no (chequeo de salud).

| Controlador | GET (leer) | POST + CSRF (cambiar) | Roles |
|---|---|---|---|
| `auth` | `login`, `password` | `authenticate`, `logout`, `changePassword` | público / cualquier usuario |
| `user` | `index`, `create`, `edit` | `store`, `update` | admin |
| `member` | `index`, `create`, `edit` | `store`, `update`, `delete` | admin, recepción |
| `class` | `index`, `create`, `edit` | `store`, `update`, `delete` | admin, recepción |
| `payment` | `index`, `create` | `store` (el monto lo fija el SERVIDOR) | admin, recepción |
| `service` | `index`, `create`, `edit` | `store`, `update`, `delete`, `contract`, `cancel` | admin, recepción |
| `locker` | `index`, `create`, `edit` | `store`, `update`, `delete`, `rent`, `release` | admin, recepción |
| `product` | `index`, `create`, `edit`, `sales` | `store`, `update`, `delete`, `restock`, `sell` | admin, recepción |
| `routine` | `index`, `create`, `show`, `edit` | `store`, `update`, `delete`, `addExercise`, `moveExercise`, `removeExercise` | admin, entrenador |
| `exercise` | `index`, `show`, `create` | `store`, `delete` | admin, entrenador |
| `assignment` | `index` | `store`, `delete` | admin, entrenador |
| `workout` | `index` | `store`, `delete` | admin, entrenador |
| `diet` | `index`, `create`, `show`, `edit` | `store`, `update`, `delete`, `setMeal`, `removeMeal`, `copyDay`, `assign`, `unassign` | admin, entrenador |

Las decisiones de arquitectura están en [docs/adr](docs/adr/README.md) y los módulos nuevos en
[MODULOS_NUEVOS.md](MODULOS_NUEVOS.md).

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

## 🖥️ Despliegue en Dos Nodos

El proyecto puede desplegarse en dos nodos separados para demostrar claramente la arquitectura Cliente-Servidor:

- **NODO 1 (Cliente)**: Nginx que entrega CSS/JS y reenvía todo al SERVIDOR (proxy inverso, cliente delgado)
- **NODO 2 (Servidor)**: Apache + PHP (dos réplicas sin estado) + PostgreSQL en red interna

Paso a paso con Docker en dos equipos: `GUIA_DOS_EQUIPOS.md`. Arquitectura y alternativa sin Docker:
`DESPLIEGUE_DOS_NODOS.md`.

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
- Confirma las credenciales en `config/database.php`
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

@xavicrip
---

**Para más información, consulta `GUIA_ESTUDIANTE.md`**

