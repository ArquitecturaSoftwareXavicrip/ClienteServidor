# Módulo 1 — Gestión de Servicios

> **Estado**: Especificación preliminar (Fase 2). No implementado en código ni en base de datos. Respeta la [Arquitectura Objetivo](../arquitectura/arquitectura-objetivo.md) (PHP + MVC + SSR + PostgreSQL).

---

## 1. Objetivo

Permitir al gimnasio administrar un **catálogo de servicios adicionales** (ej. entrenamiento personalizado, sauna, evaluación física, fisioterapia deportiva, masajes) diferenciándolo claramente de los **servicios contratados por cada miembro**, con control de precios, duración y vigencia.

---

## 2. Alcance funcional

- **Catálogo de servicios (`services`)**:
  - Registrar nuevos servicios con nombre único, descripción, precio y duración en minutos.
  - Consultar y filtrar el catálogo (todos, activos, inactivos).
  - Editar datos, precios y duración de servicios existentes.
  - Activar y desactivar servicios sin eliminar el historial asociado.
- **Contratación de servicios por miembros (`member_services`)**:
  - Asociar (contratar) un servicio activo a un miembro activo registrando fecha de inicio, fecha de fin opcional, precio aplicado y notas.
  - Consultar los servicios contratados de forma global y filtrados por miembro específico.
  - Actualizar el estado de una contratación (`active`, `completed`, `cancelled`).

---

## 3. Usuarios y permisos (Roles)

| Rol | Permisos sobre Catálogo (`services`) | Permisos sobre Contrataciones (`member_services`) |
| :--- | :--- | :--- |
| `admin` | Lectura, creación, edición, activar/desactivar | Lectura, contratación, cambio de estado |
| `employee` | Lectura | Lectura, contratación, cambio de estado |
| `instructor` | Lectura | Lectura |

*(Ver matriz completa en [Criterios de Seguridad](../seguridad/criterios-seguridad.md).)*

---

## 4. Operaciones CRUD y acciones HTTP

| Acción (`?controller=service&action=...`) | Método HTTP | Descripción |
| :--- | :--- | :--- |
| `index` | `GET` | Lista catálogo de servicios y resumen de contrataciones activas |
| `create` | `GET` | Formulario para registrar nuevo servicio |
| `store` | `POST` | Valida (CSRF + datos) y crea servicio en `services` |
| `edit` | `GET` | Formulario de edición de servicio (`id`) |
| `update` | `POST` | Valida y actualiza servicio |
| `toggleStatus` | `POST` | Activa o desactiva un servicio (`active` <-> `inactive`) |
| `assignments` | `GET` | Lista contrataciones (`member_services`), filtrable por `member_id` y `status` |
| `assignForm` | `GET` | Formulario para contratar un servicio para un miembro |
| `assignStore` | `POST` | Registra contratación en `member_services` |
| `updateAssignmentStatus` | `POST` | Cambia estado de contratación (`completed` o `cancelled`) |

---

## 5. Reglas de negocio

1. **Separación catálogo vs. contratación**: editar el precio de un servicio en `services` **no modifica** el `price_applied` de contrataciones ya registradas en `member_services`.
2. **Solo servicios activos son contratables**: no se permite crear una contratación si `services.status = 'inactive'`.
3. **Solo miembros activos**: únicamente miembros con `members.status = 'active'` pueden contratar servicios.
4. **Sin borrado físico con historial**: los servicios se desactivan lógicamente (`status = 'inactive'`) en lugar de eliminarse físicamente.
5. **Coherencia temporal**: si se especifica `end_date`, debe ser mayor o igual que `start_date`.
6. **Precio aplicado por defecto**: al contratar, si no se aprueba descuento manual, `price_applied` toma el `services.price` vigente desde el servidor (no confiar en precios manipulados desde el navegador).

---

## 6. Validaciones (Servidor obligatorio)

- `name`: requerido, `trim`, 2–100 caracteres, único (case-insensitive recomendado).
- `price` / `price_applied`: numérico decimal `>= 0.00`, máximo 2 decimales.
- `duration_minutes`: entero estrictamente mayor a `0` (ej. 15–1440).
- `status` (`services`): valor en lista blanca `['active', 'inactive']`.
- `member_id` y `service_id`: enteros positivos existentes en BD con estado `'active'`.
- `start_date`: formato `YYYY-MM-DD` válido; `end_date`: opcional, formato válido y `>= start_date`.
- `status` (`member_services`): valor en `['active', 'completed', 'cancelled']`.
- Verificación obligatoria de método `POST` y token CSRF en toda mutación.

---

## 7. Relaciones con módulos existentes

- **`members`**: relación `1:N` desde `members(id)` hacia `member_services(member_id)` (`ON DELETE RESTRICT`). Permite mostrar el historial de servicios contratados por cada miembro.
- **`payments`** *(pendiente de decisión)*: por defecto `member_services` registra `price_applied` de forma independiente a los pagos de membresía (`payments`). Si se solicita caja unificada, se podrá vincular en una fase posterior sin romper esta estructura.

---

## 8. Diseño de datos

### Tablas propuestas

#### `services`
- **PK**: `id SERIAL PRIMARY KEY`
- **Campos**: `name VARCHAR(100) NOT NULL`, `description TEXT`, `price DECIMAL(10, 2) NOT NULL`, `duration_minutes INTEGER NOT NULL`, `status VARCHAR(20) NOT NULL DEFAULT 'active'`, `created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`, `updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`.
- **Restricciones**: `UNIQUE (name)`, `CHECK (price >= 0)`, `CHECK (duration_minutes > 0)`, `CHECK (status IN ('active', 'inactive'))`.
- **Índices**: PK en `id`, `UNIQUE` en `name`, índice recomendado `idx_services_status (status)`.

#### `member_services`
- **PK**: `id SERIAL PRIMARY KEY`
- **FKs**:
  - `member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE RESTRICT`
  - `service_id INTEGER NOT NULL REFERENCES services(id) ON DELETE RESTRICT`
- **Campos**: `start_date DATE NOT NULL DEFAULT CURRENT_DATE`, `end_date DATE`, `price_applied DECIMAL(10, 2) NOT NULL`, `status VARCHAR(20) NOT NULL DEFAULT 'active'`, `notes TEXT`, `created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`.
- **Restricciones**: `CHECK (price_applied >= 0)`, `CHECK (end_date IS NULL OR end_date >= start_date)`, `CHECK (status IN ('active', 'completed', 'cancelled'))`.
- **Índices**: `idx_member_services_member_status (member_id, status)`, `idx_member_services_service (service_id)`.

---

## 9. Estructura MVC

- **Controlador**: `controllers/ServiceController.php` (`class ServiceController`).
- **Modelos**:
  - `models/Service.php` (`class Service`): CRUD de catálogo, verificación de nombre único, cambio de estado.
  - `models/MemberService.php` (`class MemberService`): registro de contrataciones, consulta con `JOIN` a `members` y `services`, filtrado por miembro, cambio de estado.
- **Vistas**:
  - `views/services/index.php` (catálogo + acciones de activar/desactivar).
  - `views/services/create.php` (crear servicio).
  - `views/services/edit.php` (editar servicio).
  - `views/services/assignments.php` (listado de servicios contratados y filtro por miembro).
  - `views/services/assign.php` (formulario para asociar servicio a miembro).

---

## 10. Casos de uso principales

1. **CU-SER-01**: El administrador crea el servicio "Entrenamiento Personal" con precio 35.00 y duración 60 minutos.
2. **CU-SER-02**: El empleado registra la contratación de "Entrenamiento Personal" para un miembro activo y verifica que aparezca en el historial del miembro.
3. **CU-SER-03**: El administrador actualiza el precio del servicio a 40.00; las contrataciones anteriores conservan 35.00.
4. **CU-SER-04**: El administrador desactiva un servicio; deja de aparecer disponible para nuevas contrataciones pero se mantiene visible en el historial pasado.

---

## 11. Casos de prueba

| ID | Escenario | Resultado esperado |
| :--- | :--- | :--- |
| **CP-SER-01** | Crear servicio con datos válidos (`POST` + CSRF + rol `admin`) | Inserta en `services` y redirige con mensaje de éxito. |
| **CP-SER-02** | Crear servicio con nombre duplicado o `price = -5` o `duration_minutes = 0` | Rechaza con errores de validación sin insertar en BD. |
| **CP-SER-03** | Intentar crear o editar servicio con rol `employee` o `instructor` | Servidor responde `HTTP 403 Forbidden`. |
| **CP-SER-04** | Asociar un servicio inactivo o a un miembro suspendido/inactivo | Servidor rechaza la contratación con mensaje controlado. |
| **CP-SER-05** | Cambiar precio en catálogo después de una contratación | `member_services.price_applied` conserva el monto original. |
| **CP-SER-06** | Consultar servicios contratados filtrando por `member_id` | Muestra solo las contrataciones de ese miembro con `JOIN` escapado contra XSS. |
| **CP-SER-07** | Enviar petición `toggleStatus` por `GET` o sin token CSRF | Servidor rechaza (`HTTP 405` o `HTTP 403`). |
