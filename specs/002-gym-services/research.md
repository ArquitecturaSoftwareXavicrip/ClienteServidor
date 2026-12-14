# Investigación Técnica y Decisiones de Diseño: Gestión de Servicios del Gimnasio

**Feature**: `002-gym-services` | **Branch**: `002-gym-services` | **Fecha**: 2026-12-14 | **Especificación**: [spec.md](spec.md)

Este documento consolida las decisiones técnicas y arquitectónicas para implementar el **Módulo de Servicios del Gimnasio** respetando la arquitectura **Cliente-Servidor**, el patrón **MVC** puro, las reglas **DevSecOps** de [constitution.md](../../.specify/memory/constitution.md) y el aislamiento de ramas para un merge limpio en `main`.

---

## 1. Controlador único (`ServiceController`) con dos modelos (`Service` y `ServiceRequest`)

- **Decision**: Registrar una única clave `'service' => 'ServiceController'` en `public/index.php` y gestionar tanto el catálogo de servicios como las contrataciones de miembros desde `controllers/ServiceController.php`, separando la persistencia en `models/Service.php` y `models/ServiceRequest.php` (reutilizando `models/Member.php`).
- **Rationale**: Mantiene una única entrada cohesiva en el router y en el menú (`?controller=service&action=...`), alineada con `member`, `class`, `payment` y `routine`, mientras respeta la separación de entidades en la capa de modelos.
- **Alternatives considered**:
  - *Controladores separados (`ServiceController` y `ServiceRequestController`)*: Descartado por fragmentar un módulo cohesivo en el menú y en el mapa `$controllers` de `public/index.php`.

## 2. Protección histórica mediante `ON DELETE RESTRICT` y `ON DELETE CASCADE`

- **Decision**:
  - `service_requests.service_id REFERENCES services(id) ON DELETE RESTRICT` combinado con verificación previa `Service::hasRequests($id)` en `ServiceController::delete()`, redirigiendo con `?error=service_has_requests`.
  - `service_requests.member_id REFERENCES members(id) ON DELETE CASCADE`, coherente con `payments.member_id`.
- **Rationale**: Garantiza `FR-007` y `SC-004` tanto en la lógica de aplicación (mensaje claro sugiriendo marcar como `No disponible`) como en el motor PostgreSQL (imposibilidad física de borrar un servicio con contrataciones históricas), y cumple `FR-013` cuando se elimina un miembro sin modificar `MemberController`.
- **Alternatives considered**:
  - *`ON DELETE CASCADE` sobre `service_id`*: Descartado porque borraría silenciosamente el historial de contrataciones de los miembros, violando `FR-007` y `SC-004`.

## 3. Unicidad de `services.name` insensible a mayúsculas y minúsculas

- **Decision**: Crear un índice único funcional `CREATE UNIQUE INDEX IF NOT EXISTS idx_services_name_lower ON services (LOWER(name))` en PostgreSQL y validar en servidor mediante `Service::nameExists(string $name, ?int $excludeId = null)` usando `LOWER(name) = LOWER(:name)`.
- **Rationale**: Evita duplicados como `"Entrenamiento Funcional"` y `"entrenamiento funcional"` en creación y edición (excluyendo el propio ID al actualizar), cumpliendo `FR-004` y `SC-002`.
- **Alternatives considered**:
  - *`UNIQUE(name)` sensible a mayúsculas*: Descartado porque permitiría nombres visualmente idénticos variando únicamente capitalización.

## 4. Búsqueda y filtrado parametrizado seguro (`ILIKE`)

- **Decision**: Implementar filtros combinables (`category`, `status`, `search`) en `Service::getAll(array $filters = [])` usando `prepare()` + `execute()` con parámetros nombrados y `ILIKE :search` sobre `(s.name ILIKE :search OR COALESCE(s.specialist, '') ILIKE :search)`.
- **Rationale**: Aprovecha `ILIKE` nativo de PostgreSQL de forma segura frente a SQL Injection (cero interpolación, cero `->query()`) y mantiene la lógica de filtrado en el SERVIDOR sin depender de JavaScript en el CLIENTE.
- **Alternatives considered**:
  - *Filtrado en JavaScript sobre el DOM*: Descartado para preservar la arquitectura Cliente-Servidor pura y permitir URLs GET compartibles/recargables.

## 5. Validación de fechas, montos, longitudes y agregación estricta en PostgreSQL

- **Decision**:
  - Validar `service_date` con `DateTime::createFromFormat('Y-m-d', $date)` comprobando coincidencia exacta (`$dt->format('Y-m-d') === $date`).
  - Validar `price` y `agreed_amount` en rango numérico `0.00` a `10000.00` (`is_numeric`, no negativo, `<= 10000`) y `duration_minutes` entero entre `5` y `480`.
  - Medir longitudes con helper `stringLength()` (`mb_strlen($v, 'UTF-8')` con respaldo `strlen($v)` cuando `ext-mbstring` no esté disponible).
  - Calcular `request_count` en `Service::getAll()` y `Service::getById()` mediante subconsulta agregada `(SELECT service_id, COUNT(*) AS request_count FROM service_requests GROUP BY service_id)` compatible con `GROUP BY` estricto de PostgreSQL (`SQLSTATE[42803]`).
- **Rationale**: Evita errores en tiempo de ejecución en PHP 7.4+/8.1 y PostgreSQL 12+/14, asegurando validaciones deterministas.
- **Alternatives considered**:
  - *`GROUP BY s.id` sin todas las columnas*: Descartado porque PostgreSQL lo rechaza si no se agrupan todas las columnas no agregadas.

## 6. Preservación de entradas y guardias `POST` (`FR-005`)

- **Decision**: Exigir `$_SERVER['REQUEST_METHOD'] === 'POST'` en `store`, `update`, `storeRequest` y `updateRequest` (redirigiendo a `index` si llega `GET`); ante errores de validación, combinar `$_POST` sobre los datos existentes (conservando `id` y `service_id`) para no perder la edición del usuario.
- **Rationale**: Cumple `FR-005` y `SC-002` con UX consistente y previene envíos accidentales por URL `GET`.
- **Alternatives considered**:
  - *Recargar el registro original desde BD al fallar `update`*: Descartado porque borra los cambios que el usuario intentaba corregir.

## 7. Aislamiento de rama y merges limpios hacia `main`

- **Decision**: Mantener cambios mínimos y exclusivamente aditivos en los archivos compartidos (`public/index.php`, `views/layouts/header.php`, `database/schema.sql`, `public/assets/css/style.css`), aislando toda la implementación nueva en `models/Service*.php`, `controllers/ServiceController.php`, `views/services/*` y `specs/002-gym-services/*`.
- **Rationale**: Facilita integrar posteriormente esta rama (`002-gym-services`) junto con `003-access-management` y ramas de otros integrantes sobre `main` minimizando conflictos.
- **Alternatives considered**:
  - *Refactorizar controladores o modelos existentes en esta rama*: Descartado para evitar conflictos innecesarios con el trabajo paralelo de otros colaboradores.

## 8. Cumplimiento estricto DevSecOps y verificación en Docker

- **Decision**: Usar `prepare()` + `execute()` en el 100% de las consultas (cero `->query()`), sanitizar el 100% de variables impresas en `views/services/*.php` con `htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8')`, cumplir PSR-12 + PHPStan nivel 5 y validar de extremo a extremo sobre el entorno Docker de 2 nodos (`gimnasio-cliente` `10.28.0.10`, `gimnasio-servidor` `10.28.0.20`, `gimnasio-db` `10.28.0.21`).
- **Rationale**: Garantiza cumplimiento de `.github/workflows/ci-cd.yml` y verificación real antes del merge a `main`.
- **Alternatives considered**: Ninguna.
