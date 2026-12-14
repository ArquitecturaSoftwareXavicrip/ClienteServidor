# Modelo de Datos: Gestión de Servicios del Gimnasio

**Feature**: `002-gym-services` | **Fecha**: 2026-12-14 | **Base**: [spec.md](spec.md), [research.md](research.md)

---

## 1. Diagrama Entidad-Relación (PostgreSQL)

```text
+-----------------------------------+          +------------------------------------+          +--------------------+
|             services              |          |          service_requests          |          |      members       |
+-----------------------------------+          +------------------------------------+          +--------------------+
| PK id                             |<--1..N---| PK id                              |---N..1-->| PK id              |
|    name (VARCHAR 100, UNIQUE)     | ON DEL   | FK service_id (NOT NULL)           | ON DEL   |    name            |
|    category (VARCHAR 60)          | RESTRICT | FK member_id (NOT NULL)            | CASCADE  |    email (UNIQUE)  |
|    price (DECIMAL 10,2)           |          |    service_date (DATE)             |          |    phone           |
|    duration_minutes (5..480)      |          |    agreed_amount (DECIMAL 10,2)    |          |    registration_dt |
|    specialist (VARCHAR 100, NULL) |          |    status (pending|confirmed|...)   |          |    status          |
|    description (TEXT, NULL)       |          |    notes (TEXT, NULL)              |          |    created_at      |
|    status (available|unavailable) |          |    created_at (TIMESTAMP)          |          +--------------------+
|    created_at (TIMESTAMP)         |          +------------------------------------+
+-----------------------------------+
```

---

## 2. Definición de Entidades y Tablas

### 2.1. `services` (Nueva tabla en `database/schema.sql`)

Representa un servicio adicional ofrecido en el catálogo del gimnasio.

| Columna | Tipo PostgreSQL | Restricciones | Default | Descripción |
|---------|-----------------|---------------|---------|-------------|
| `id` | `SERIAL` | `PRIMARY KEY` | Autoincremental | Identificador único del servicio |
| `name` | `VARCHAR(100)` | `NOT NULL`, índice único `LOWER(name)` | — | Nombre único del servicio (insensible a mayúsculas) |
| `category` | `VARCHAR(60)` | `NOT NULL`, `CHECK (category IN ('Entrenamiento Personal', 'Nutrición', 'Fisioterapia', 'Bienestar y Spa', 'Evaluación Física', 'Otros'))` | — | Categoría del servicio |
| `price` | `DECIMAL(10, 2)` | `NOT NULL`, `CHECK (price >= 0 AND price <= 10000)` | — | Precio unitario de referencia |
| `duration_minutes` | `INTEGER` | `NOT NULL`, `CHECK (duration_minutes BETWEEN 5 AND 480)` | — | Duración estimada de la sesión (minutos) |
| `specialist` | `VARCHAR(100)` | `NULL` | `NULL` | Especialista o responsable asignado (opcional) |
| `description` | `TEXT` | `NULL` | `NULL` | Descripción detallada del servicio (opcional) |
| `status` | `VARCHAR(20)` | `NOT NULL`, `CHECK (status IN ('available', 'unavailable'))` | `'available'` | Disponibilidad (`available` = Disponible, `unavailable` = No disponible) |
| `created_at` | `TIMESTAMP` | `NOT NULL` | `CURRENT_TIMESTAMP` | Fecha y hora de registro |

**Índices**:
- `idx_services_name_lower` (`UNIQUE` sobre `LOWER(name)`) para garantizar unicidad sin distinguir mayúsculas/minúsculas.
- `idx_services_category_status` sobre `services(category, status)` para acelerar filtros combinados.

**Nota de consulta PostgreSQL (`request_count`)**:
- Al consultar servicios con conteo de contrataciones en `models/Service.php`, se MUST respetar `GROUP BY` estricto uniendo la subconsulta agregada `(SELECT service_id, COUNT(*) AS request_count FROM service_requests GROUP BY service_id)` para evitar errores `SQLSTATE[42803]`.

---

### 2.2. `service_requests` (Nueva tabla en `database/schema.sql`)

Representa la contratación o solicitud de un servicio específico por parte de un miembro del gimnasio.

| Columna | Tipo PostgreSQL | Restricciones | Default | Descripción |
|---------|-----------------|---------------|---------|-------------|
| `id` | `SERIAL` | `PRIMARY KEY` | Autoincremental | Identificador único de la contratación |
| `service_id` | `INTEGER` | `NOT NULL`, `REFERENCES services(id) ON DELETE RESTRICT` | — | Servicio contratado (impide borrar servicio con historial) |
| `member_id` | `INTEGER` | `NOT NULL`, `REFERENCES members(id) ON DELETE CASCADE` | — | Miembro que adquiere el servicio |
| `service_date` | `DATE` | `NOT NULL` | `CURRENT_DATE` | Fecha programada o de realización del servicio |
| `agreed_amount` | `DECIMAL(10, 2)` | `NOT NULL`, `CHECK (agreed_amount >= 0 AND agreed_amount <= 10000)` | — | Monto acordado al momento del registro |
| `status` | `VARCHAR(20)` | `NOT NULL`, `CHECK (status IN ('pending', 'confirmed', 'completed', 'cancelled'))` | `'pending'` | Estado operativo (`Pendiente`, `Confirmada`, `Completada`, `Cancelada`) |
| `notes` | `TEXT` | `NULL` | `NULL` | Observaciones o indicaciones de la contratación |
| `created_at` | `TIMESTAMP` | `NOT NULL` | `CURRENT_TIMESTAMP` | Fecha y hora de registro |

**Índices**:
- `idx_service_requests_service_id` sobre `service_requests(service_id, service_date DESC)`.
- `idx_service_requests_member_id` sobre `service_requests(member_id)`.

---

### 2.3. `members` (Tabla existente - sin modificaciones de estructura)

Se referencia desde `service_requests.member_id` con `ON DELETE CASCADE`, coherente con `payments`.

---

## 3. Reglas de Validación (SERVIDOR)

Todas las entradas se recortan (`trim`) en `controllers/ServiceController.php`. Para longitudes máximas se usa el helper `stringLength()` (`mb_strlen($v, 'UTF-8')` con respaldo `strlen($v)`).

### 3.1. Validación de Servicio (`ServiceController::validateService`)

| Campo | Regla obligatoria | Rango / Longitud / Catálogo | Mensaje de error (español) |
|-------|-------------------|-----------------------------|----------------------------|
| `name` | Requerido, no solo espacios, único (`Service::nameExists`) | `1..100` caracteres (`stringLength`) | `'El nombre del servicio es requerido'` / `'El nombre no puede superar 100 caracteres'` / `'Ya existe un servicio registrado con ese nombre'` |
| `category` | Requerido | Catálogo `Service::CATEGORIES` | `'Debe seleccionar una categoría válida'` |
| `price` | Requerido, numérico | `0.00 <= valor <= 10000.00` | `'El precio debe ser un valor numérico entre 0.00 y 10000.00'` |
| `duration_minutes` | Requerido, entero válido | `5 <= valor <= 480` | `'La duración debe ser un número entero entre 5 y 480 minutos'` |
| `specialist` | Opcional (`''` -> `null`) | `0..100` caracteres (`stringLength`) | `'El nombre del especialista no puede superar 100 caracteres'` |
| `description` | Opcional (`''` -> `null`) | Texto libre | — |
| `status` | Requerido (`'available'` por defecto en alta) | `'available'`, `'unavailable'` | `'El estado seleccionado no es válido'` |

### 3.2. Validación de Contratación (`ServiceController::validateRequest`)

| Campo | Regla obligatoria | Rango / Longitud / Catálogo | Mensaje de error (español) |
|-------|-------------------|-----------------------------|----------------------------|
| `member_id` | Requerido, entero > 0 existente en `members` | Existente vía `Member::getById()` | `'Debe seleccionar un miembro válido'` |
| `service_date` | Requerido, fecha válida `Y-m-d` | Formato exacto `YYYY-MM-DD` | `'La fecha del servicio es requerida y debe tener un formato válido'` |
| `agreed_amount` | Requerido, numérico | `0.00 <= valor <= 10000.00` | `'El monto acordado debe ser un valor numérico entre 0.00 y 10000.00'` |
| `status` | Requerido (`'pending'` por defecto en alta) | `'pending'`, `'confirmed'`, `'completed'`, `'cancelled'` | `'El estado de la contratación no es válido'` |
| `notes` | Opcional (`''` -> `null`) | Texto libre | — |

---

## 4. Transiciones de Estado y Reglas de Integridad

1. **Disponibilidad del Servicio (`services.status`)**:
   - `'available'` (`Disponible`) $\leftrightarrow$ `'unavailable'` (`No disponible`).
   - Solo los servicios en estado `'available'` admiten **nuevas** contrataciones (`createRequest` / `storeRequest`).
   - Cambiar un servicio a `'unavailable'` conserva las contrataciones existentes y permite seguir editándolas/completándolas.
2. **Eliminación de Servicio**:
   - Si `Service::hasRequests($id)` es `true`, se bloquea la eliminación y se redirige con `?error=service_has_requests`.
   - Además PostgreSQL refuerza `ON DELETE RESTRICT` en `service_requests.service_id`.
3. **Inmutabilidad del Monto Acordado**:
   - Al editar `services.price`, `service_requests.agreed_amount` de contrataciones pasadas no se modifica.

---

## 5. Estrategia de Datos Iniciales Idempotentes (`FR-015`)

En `database/schema.sql`, se sembrarán **4 servicios** (2 con contrataciones y 2 sin contrataciones para poder probar tanto el bloqueo como la eliminación limpia) y **2 contrataciones** de ejemplo usando `INSERT ... SELECT ... WHERE NOT EXISTS`:

1. **"Evaluación Física Inicial"** (`Evaluación Física`, `$25.00`, `45` min, `Lic. Sofía Méndez`, `available`) — *con 1 contratación de `juan.perez@email.com` (`completed`)*.
2. **"Sesión de Entrenamiento Personal"** (`Entrenamiento Personal`, `$35.00`, `60` min, `Carlos Vega`, `available`) — *con 1 contratación de `maria.garcia@email.com` (`confirmed`)*.
3. **"Asesoría Nutricional Deportiva"** (`Nutrición`, `$40.00`, `50` min, `Dra. Elena Torres`, `available`) — *sin contrataciones iniciales*.
4. **"Masaje de Descarga Muscular"** (`Bienestar y Spa`, `$45.00`, `45` min, `Ana Ruiz`, `unavailable`) — *sin contrataciones iniciales, útil para validar el bloqueo de contratación en servicio no disponible*.
