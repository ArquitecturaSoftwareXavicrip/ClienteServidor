# Módulo 5 — Gestión de Accesos

> **Estado**: Especificación preliminar (Fase 2). No implementado en código ni en base de datos. Respeta la [Arquitectura Objetivo](../arquitectura/arquitectura-objetivo.md) (PHP + MVC + SSR + PostgreSQL).

---

## 1. Objetivo

Controlar y auditar el ingreso y salida de los miembros al gimnasio, validando automáticamente el estado del miembro y la vigencia de su membresía en el servidor, y registrando tanto los **accesos autorizados** como los **accesos denegados con su motivo**.

---

## 2. Alcance funcional

- Registrar intentos de **entrada** de un miembro: el servidor evalúa automáticamente las reglas de admisión y guarda el evento como `allowed` o `denied` (con motivo).
- Registrar la **salida** (`exit_at`) de miembros que tienen una entrada autorizada actualmente abierta.
- Consultar el historial general de accesos (filtrable por fecha, miembro y estado `allowed`/`denied`).
- Consultar accesos de un miembro específico.
- Visualizar qué miembros se encuentran actualmente dentro del gimnasio (`access_status = 'allowed' AND exit_at IS NULL`).

---

## 3. Usuarios y permisos (Roles)

| Rol | Registro de entradas/salidas | Consulta de historial |
| :--- | :--- | :--- |
| `admin` | Registrar entrada, registrar salida | Lectura completa y filtros |
| `employee` | Registrar entrada, registrar salida | Lectura completa y filtros |
| `instructor` | Sin permiso de escritura | Lectura |

---

## 4. Operaciones CRUD y acciones HTTP

| Acción (`?controller=access&action=...`) | Método HTTP | Descripción |
| :--- | :--- | :--- |
| `index` | `GET` | Panel de accesos recientes, miembros actualmente dentro y filtros por fecha/estado/miembro |
| `create` | `GET` | Formulario rápido para registrar intento de ingreso de un miembro |
| `checkIn` | `POST` | Evalúa elegibilidad del miembro y registra entrada (`allowed` o `denied` + `denial_reason`) |
| `checkOut` | `POST` | Registra `exit_at = CURRENT_TIMESTAMP` para un acceso autorizado abierto (`id`) |
| `byMember` | `GET` | Historial de accesos filtrado por `member_id` |

*(Nota: Los registros de `access_logs` son de auditoría; **no** se exponen acciones de edición ni eliminación física.)*

---

## 5. Definición de membresía vigente (Integración crítica con `payments` y `membership_types`)

La auditoría de Fase 1 verificó que **el esquema actual NO posee una columna de fecha de vencimiento** en `members` ni en `payments`. Hoy únicamente existen:
- `payments.payment_date` (`DATE`)
- `membership_types.duration_days` (`INTEGER`)

Por ello, se documentan las dos alternativas técnicas para determinar la vigencia (registradas en [ADR-004](../arquitectura/decisiones-arquitectonicas.md#adr-004--determinación-de-vigencia-de-membresía-para-gestión-de-accesos)):

### Alternativa A — Modificación aditiva recomendada sobre `payments` *(Pendiente de aprobación)*
- Añadir a `payments`:
  - `coverage_start_date DATE`
  - `coverage_end_date DATE` (`CHECK (coverage_end_date >= coverage_start_date)`)
- Al registrar un pago en `PaymentController::store()`, el servidor calcula automáticamente:
  - `coverage_start_date`: `payment_date` (o el día siguiente al último `coverage_end_date` vigente si es una renovación anticipada).
  - `coverage_end_date`: `coverage_start_date + (duration_days * INTERVAL '1 day')`.
- Para pagos históricos previos a la migración, un backfill idempotente inicializa `coverage_start_date = payment_date` y `coverage_end_date = payment_date + duration_days`.
- **Definición de membresía vigente**: existe al menos un pago del miembro tal que `CURRENT_DATE BETWEEN coverage_start_date AND coverage_end_date`.

### Alternativa B — Cálculo derivado sin modificar `payments` *(Respaldo si no se aprueba alterar `payments`)*
- Evaluar dinámicamente el pago más reciente del miembro unido a `membership_types`:
  - Vigente si `(p.payment_date + (mt.duration_days * INTERVAL '1 day'))::date >= CURRENT_DATE`.
- **Limitación documentada**: si en el futuro se modifica `membership_types.duration_days`, cambia retroactivamente la vigencia de pagos antiguos; además no modela renovaciones adelantadas.

---

## 6. Reglas de negocio

1. **Evaluación obligatoria en el servidor**: el cliente nunca decide si un acceso es `allowed` o `denied`; lo determina `AccessController` consultando `members` y `payments`.
2. **Condiciones para acceso `allowed`**:
   - El miembro existe en `members`.
   - `members.status === 'active'`.
   - El miembro posee una **membresía vigente** según la regla aprobada en ADR-004.
   - *(Regla recomendada)* El miembro no tiene ya una entrada abierta sin salida (`exit_at IS NULL`) en el mismo día, salvo cierre previo.
3. **Registro obligatorio de accesos denegados**:
   - Si el miembro está `'inactive'` -> guardar `access_status = 'denied'`, `denial_reason = 'Miembro inactivo'`.
   - Si el miembro está `'suspended'` -> guardar `access_status = 'denied'`, `denial_reason = 'Miembro suspendido'`.
   - Si no registra pagos -> guardar `access_status = 'denied'`, `denial_reason = 'Sin pagos de membresía registrados'`.
   - Si su membresía venció -> guardar `access_status = 'denied'`, `denial_reason = 'Membresía vencida'`.
4. **Salida exclusiva sobre accesos permitidos abiertos**: `checkOut` solo actualiza registros con `access_status = 'allowed'` y `exit_at IS NULL`.
5. **Trazabilidad de respaldo**: cuando el acceso es `allowed`, se guarda `payment_id` apuntando al pago que otorgó vigencia y `registered_by_user_id` apuntando al usuario autenticado que atendió el ingreso.

---

## 7. Validaciones (Servidor obligatorio)

- `member_id`: entero positivo existente en `members`.
- `id` (en `checkOut`): entero positivo existente en `access_logs` con `access_status = 'allowed'` y `exit_at IS NULL`.
- Filtros de consulta (`date_from`, `date_to`, `status`): formatos de fecha `YYYY-MM-DD` válidos y `status` en `['', 'allowed', 'denied']`.
- Verificación obligatoria de método `POST` y token CSRF en `checkIn` y `checkOut`.

---

## 8. Relaciones con módulos existentes

- **`members`**: `FK member_id -> members(id) ON DELETE RESTRICT` (consulta `status` y nombre).
- **`payments`** y **`membership_types`**: consulta de membresía vigente y referencia opcional `payment_id -> payments(id) ON DELETE SET NULL`.
- **`users`**: referencia opcional `registered_by_user_id -> users(id) ON DELETE SET NULL` para auditoría.

---

## 9. Diseño de datos

### Tabla propuesta: `access_logs`
- **PK**: `id SERIAL PRIMARY KEY`
- **FKs**:
  - `member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE RESTRICT`
  - `payment_id INTEGER NULL REFERENCES payments(id) ON DELETE SET NULL`
  - `registered_by_user_id INTEGER NULL REFERENCES users(id) ON DELETE SET NULL`
- **Campos**: `entry_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`, `exit_at TIMESTAMP`, `access_status VARCHAR(20) NOT NULL`, `denial_reason VARCHAR(255)`, `notes TEXT`, `created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`.
- **Restricciones**:
  - `CHECK (access_status IN ('allowed', 'denied'))`
  - `CHECK (exit_at IS NULL OR exit_at >= entry_at)`
  - `CHECK ((access_status = 'allowed' AND denial_reason IS NULL) OR (access_status = 'denied' AND denial_reason IS NOT NULL AND exit_at IS NULL))`
- **Índices**:
  - `idx_access_logs_member_entry (member_id, entry_at DESC)`
  - `idx_access_logs_status_entry (access_status, entry_at DESC)`

---

## 10. Estructura MVC

- **Controlador**: `controllers/AccessController.php` (`class AccessController`).
- **Modelo**: `models/AccessLog.php` (`class AccessLog`) — reutiliza `models/Member.php` y consultas de vigencia sobre `models/Payment.php`.
- **Vistas**:
  - `views/access/index.php` (historial con filtros, badges `Autorizado`/`Denegado`, motivos y botón `Registrar Salida` vía formulario `POST`).
  - `views/access/create.php` (formulario de control de entrada).
  - `views/access/member_history.php` (historial individual por miembro).

---

## 11. Casos de uso principales

1. **CU-ACC-01**: Un miembro activo con pago mensual vigente llega a recepción; el empleado registra la entrada y el sistema la autoriza (`allowed`) vinculando el `payment_id`.
2. **CU-ACC-02**: Un miembro con estado `suspended` intenta ingresar; el sistema deniega el ingreso, muestra alerta clara y guarda el intento en `access_logs` con `access_status = 'denied'` y motivo `"Miembro suspendido"`.
3. **CU-ACC-03**: Un miembro activo cuya última membresía venció ayer intenta ingresar; el sistema registra `denied` con motivo `"Membresía vencida"`.
4. **CU-ACC-04**: Al finalizar su entrenamiento, el empleado registra la salida (`checkOut`) cerrando el `exit_at` del acceso abierto.

---

## 12. Casos de prueba

| ID | Escenario | Resultado esperado |
| :--- | :--- | :--- |
| **CP-ACC-01** | Check-in de miembro `active` con pago vigente | Inserta `access_status = 'allowed'`, `payment_id` poblado, `denial_reason = NULL`. |
| **CP-ACC-02** | Check-in de miembro `inactive` o `suspended` | Inserta `access_status = 'denied'` con `denial_reason` específico y `exit_at = NULL`. |
| **CP-ACC-03** | Check-in de miembro `active` sin pagos o con membresía expirada | Inserta `access_status = 'denied'` con motivo de falta/vencimiento de membresía. |
| **CP-ACC-04** | Check-out sobre un acceso `allowed` abierto | Actualiza `exit_at >= entry_at`. |
| **CP-ACC-05** | Intentar check-out sobre un acceso `denied` o ya cerrado | Servidor rechaza con mensaje controlado sin alterar el registro. |
| **CP-ACC-06** | Consultar historial filtrado por `member_id` y por estado `denied` | Muestra únicamente los registros coincidentes con salidas escapadas. |
| **CP-ACC-07** | Intentar `checkIn` o `checkOut` con rol `instructor` o sin CSRF | Servidor responde `HTTP 403 Forbidden`. |
