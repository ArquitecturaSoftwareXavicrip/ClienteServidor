# Instrucciones de Ejecución — Proyecto Gym Cliente-Servidor

## 1. Requisitos previos

- **PHP 8.0 o superior** (recomendado PHP 8.1+) con extensiones `pdo`, `pdo_pgsql` y `mbstring`.
- **PostgreSQL 14 o superior** (escuchando en `127.0.0.1:5432`).
- **Composer** (para herramientas de calidad y pruebas: `phpcs`, `phpstan`, `phpunit`, `composer audit`).
- Para despliegue distribuido en dos nodos: **Nginx** en Nodo 1 y **Nginx + PHP-FPM + PostgreSQL** en Nodo 2 (ver [DESPLIEGUE_DOS_NODOS.md](./DESPLIEGUE_DOS_NODOS.md)).

---

## 2. Configurar variables de entorno (`.env`)

Las credenciales de base de datos **nunca se escriben en `config/database.php`** ni se versionan en Git.

1. Copia la plantilla `.env.example` a `.env` en la raíz del proyecto:
   ```bash
   cp .env.example .env
   ```
2. Edita `.env` con los datos locales de tu PostgreSQL:
   ```env
   APP_ENV=development
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_NAME=gimnasio_db
   DB_USER=postgres
   DB_PASS=tu_contraseña_local
   SESSION_NAME=GYMSESSID
   SESSION_COOKIE_SECURE=false
   SESSION_LIFETIME=3600
   ```

---

## 3. Crear y migrar la base de datos (idempotente)

### Opción A: Script automatizado (Linux/macOS)
```bash
./setup-db.sh
```

### Opción B: Manual con `psql`
```bash
createdb -h 127.0.0.1 -U postgres gimnasio_db
psql -h 127.0.0.1 -U postgres -d gimnasio_db -v ON_ERROR_STOP=1 -f database/schema.sql
```

Si actualizas una base de datos existente de una fase anterior sin borrar registros previos:
```bash
psql -h 127.0.0.1 -U postgres -d gimnasio_db -v ON_ERROR_STOP=1 -f database/migrations/2026_03_fase3_saneamiento.sql
```

---

## 4. Inicializar el primer usuario administrador

Por seguridad, el repositorio no incluye contraseñas hardcodeadas. Crea el primer usuario `admin` desde CLI:

```bash
INITIAL_ADMIN_EMAIL=admin@gimnasio.local \
INITIAL_ADMIN_NAME="Administrador Principal" \
INITIAL_ADMIN_PASSWORD="GymAdmin2026" \
php database/seed_users.php
```

Desde la interfaz web (sección **Usuarios**), el administrador podrá crear cuentas con los roles aprobados: `admin`, `employee` e `instructor`.

---

## 5. Iniciar la aplicación en desarrollo local

```bash
cd public
php -S 127.0.0.1:8000
```

O utilizando `./run.sh`. Luego abre `http://127.0.0.1:8000/index.php` e inicia sesión.

---

## 6. Ejecutar validaciones de calidad y pruebas

```bash
# Instalar herramientas de desarrollo
composer install

# Estándar PSR-12 (PHP_CodeSniffer)
composer lint

# Análisis estático (PHPStan nivel 5)
composer analyse

# Pruebas unitarias (PHPUnit)
composer test

# Pruebas unitarias + integración PostgreSQL
DB_TEST_ENABLED=true DB_HOST=127.0.0.1 DB_PORT=5432 DB_NAME=gimnasio_db DB_USER=postgres DB_PASS=tu_clave \
  ./vendor/bin/phpunit --testdox

# Auditoría de dependencias
composer security

# Verificación local consolidada
./run-pipeline.sh
```
