# Estrategia de Pruebas del Proyecto

> **Estado actualizado (Fase 3)**: Se creó `phpunit.xml` y la suite inicial en `tests/` (`tests/bootstrap.php`, `tests/Unit/SecurityAndValidatorTest.php`, `tests/Unit/PermissionsAndAuthTest.php`, `tests/Unit/PaymentCoverageTest.php` y `tests/Integration/DatabaseSchemaIntegrationTest.php`), integrada de forma bloqueante en `.github/workflows/ci-cd.yml`. Debido a que el entorno local carece de `php`, `composer` y `psql`, las pruebas automatizadas están **implementadas pero pendientes de ejecución en runtime** (CI o equipo con PHP 8.1+ y PostgreSQL 14+).

---

## 1. Principio rector

**Ningún módulo o incremento se considera terminado hasta que sus pruebas de calidad, base de datos, funcionalidad, seguridad y despliegue hayan sido ejecutadas y aprobadas.**

---

## 2. Niveles de prueba obligatorios

### Nivel 1 — Verificación estática y de estándares (Automática en CI y local)
- **Sintaxis PHP**: `php -l` sobre todos los archivos `.php` propagando errores.
- **Estándar de código**: `PHP_CodeSniffer` (`PSR-12`) según `.phpcs.xml`.
- **Análisis estático**: `PHPStan` nivel 5 según `phpstan.neon`.
- **Seguridad estática y dependencias**: `composer audit`, detección de secretos y validación de funciones peligrosas / SQL parametrizado.

### Nivel 2 — Pruebas de Base de Datos (Integración con PostgreSQL 14+)
- **Idempotencia**: ejecutar `psql -v ON_ERROR_STOP=1 -f database/schema.sql` **dos veces consecutivas** y confirmar:
  - Código de salida `0` en ambas ejecuciones.
  - Mismo conteo de filas de semillas tras la primera y la segunda ejecución (sin duplicados).
- **Integridad estructural**:
  - Verificar creación de todas las tablas, PKs, FKs, restricciones `CHECK`, `UNIQUE` e índices.
- **Pruebas de restricciones críticas en motor PostgreSQL**:
  - Insertar precios, stock o cantidades negativas -> debe fallar por `CHECK`.
  - Insertar dos asignaciones `active` para el mismo `locker_id` -> debe fallar por `uq_locker_active_assignment`.
  - Insertar `access_status = 'denied'` sin `denial_reason` o con `exit_at` -> debe fallar por `CHECK`.
  - Insertar dos comidas del mismo `meal_type` y `day_of_week` en un mismo `diet_plan_id` -> debe fallar por `UNIQUE`.
  - Intentar eliminar físicamente un producto con ventas o un casillero con asignaciones -> debe fallar por `ON DELETE RESTRICT`.

### Nivel 3 — Pruebas Unitarias e Integración PHP (PHPUnit)
Se configurará `phpunit.xml` y una estructura `tests/`:
- `tests/Unit/`: validadores de entrada, helper de escape `e()`, generador/validador CSRF, cálculo de vigencia de membresía y permisos RBAC.
- `tests/Integration/`: operaciones de modelos contra una base de datos PostgreSQL de prueba (`test_gimnasio_db`), cubriendo:
  - CRUD completo de cada módulo.
  - Transacciones con `ROLLBACK` en **Casilleros** (doble asignación) y **Productos** (venta con stock insuficiente o fallo intermedio).
  - Reglas de autorización y denegación de **Accesos** (miembro activo vigente, inactivo, suspendido, sin pagos, membresía vencida).

### Nivel 4 — Pruebas de Seguridad (Negativas)
Cada incremento debe pasar las siguientes pruebas de seguridad:
- **SQL Injection**: enviar cargas como `' OR '1'='1` en filtros, búsquedas e IDs -> el sistema rechaza o trata como literal sin error SQL expuesto.
- **XSS**: enviar `<script>alert(1)</script>` y `" onmouseover="alert(1)` en campos de texto y query string (`action`) -> salida siempre escapada en HTML.
- **CSRF**: enviar peticiones `POST` sin `csrf_token` o con token alterado -> respuesta `HTTP 403`.
- **Métodos HTTP**: invocar `delete`, `store`, `update`, `release`, `checkIn`, `saleStore` mediante `GET` -> respuesta `HTTP 405`.
- **Control de acceso (RBAC)**:
  - Usuario no autenticado intentando abrir cualquier módulo -> redirección a login.
  - Rol `employee` intentando crear servicio/producto o editar rutina/dieta -> `HTTP 403`.
  - Rol `instructor` intentando registrar venta o acceso -> `HTTP 403`.
- **Manejo de errores**: forzar ID inexistente o parámetro inválido (`?id=abc`) -> respuesta controlada (`400`/`404`) sin filtrar `PDOException` ni rutas internas.

### Nivel 5 — Pruebas Funcionales End-to-End en Dos Nodos (Arquitectura A)
- Navegar la aplicación exclusivamente desde `http://<IP_NODO_1>/index.php`.
- Ejecutar el flujo completo de inicio de sesión, CRUD de los módulos existentes y los 6 módulos nuevos, redirecciones PRG y cierre de sesión.
- Confirmar que:
  - Las cookies de sesión funcionan correctamente a través del proxy inverso Nginx del Nodo 1.
  - Los encabezados `Location` nunca exponen la IP del Nodo 2.
  - Los logs de Nginx en Nodo 1 y Nodo 2 registran las peticiones encadenadas.
  - Desde Nodo 1 se confirma que el puerto `5432` del Nodo 2 es inaccesible (PostgreSQL aislado exclusivamente al Nodo 2).

---

## 3. Trazabilidad de casos de prueba por módulo

| Módulo | Casos de prueba especificados | Documento fuente |
| :--- | :--- | :--- |
| **Servicios** | `CP-SER-01` a `CP-SER-07` | [servicios.md](../modulos/servicios.md) |
| **Casilleros** | `CP-CAS-01` a `CP-CAS-08` | [casilleros.md](../modulos/casilleros.md) |
| **Rutinas de ejercicios** | `CP-RUT-01` a `CP-RUT-07` | [rutinas-ejercicios.md](../modulos/rutinas-ejercicios.md) |
| **Alimentación y dietas** | `CP-DIE-01` a `CP-DIE-07` | [alimentacion-dietas.md](../modulos/alimentacion-dietas.md) |
| **Accesos** | `CP-ACC-01` a `CP-ACC-07` | [accesos.md](../modulos/accesos.md) |
| **Productos del gimnasio** | `CP-PRO-01` a `CP-PRO-07` | [productos-gym.md](../modulos/productos-gym.md) |
| **Pipeline DevSecOps** | Pruebas negativas `PN-01` a `PN-06` | [criterios-devsecops.md](../seguridad/criterios-devsecops.md) |

---

## 4. Criterio de definición de "Terminado" (Definition of Done)

Un incremento puede marcarse como terminado únicamente cuando:
1. Cumple todas las reglas de [Reglas Obligatorias de Desarrollo](./reglas-obligatorias.md).
2. Pasa sintaxis PHP, PSR-12 (`phpcs`) y `PHPStan` nivel 5 sin errores.
3. Su esquema SQL es idempotente y pasa la validación PostgreSQL con `ON_ERROR_STOP=1`.
4. Todos sus casos de prueba (`CP-*`) y pruebas de seguridad negativas pasan.
5. No introduce regresiones sobre los módulos ya existentes.
6. Su documentación asociada queda actualizada.
