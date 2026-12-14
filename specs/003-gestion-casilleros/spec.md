# Feature Specification: Gestión de Casilleros

**Feature Branch**: `003-gestion-casilleros`

**Created**: 2026-12-14

**Status**: Draft

**Input**: User description: "Módulo gestionar casilleros (especificación completa estándar propuesta para revisión)"

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Consultar y registrar casilleros (Priority: P1)

Como personal administrativo del gimnasio, quiero consultar el inventario de casilleros desde el menú principal y registrar nuevos casilleros con su número, ubicación y estado, para saber con qué casilleros cuenta el gimnasio y cuáles están disponibles.

**Why this priority**: Sin un inventario de casilleros no existe nada que asignar, liberar o filtrar. Es la base del módulo.

**Independent Test**: Se accede a la sección "Casilleros" desde el menú, se verifica el listado inicial, se crea un casillero con datos válidos y se comprueba que aparece como "Disponible"; se envía un formulario con datos inválidos y se verifica que se muestran errores sin perder lo escrito.

**Acceptance Scenarios**:

1. **Given** que el usuario navega en la aplicación, **When** selecciona "Casilleros" en la barra de navegación, **Then** ve el listado con número, ubicación, estado, miembro asignado (o "—") y fecha de asignación.
2. **Given** que el usuario está en el listado y elige registrar un casillero, **When** completa número, ubicación y estado inicial y envía el formulario, **Then** el casillero queda registrado, el sistema regresa al listado y muestra un mensaje de confirmación.
3. **Given** que el usuario intenta registrar un casillero con número vacío o ya existente, **When** envía el formulario, **Then** el sistema rechaza el registro, permanece en el formulario con mensajes de error junto a los campos afectados y conserva los valores ingresados.

---

### User Story 2 - Asignar y liberar casilleros a miembros (Priority: P2)

Como personal administrativo, quiero asignar un casillero disponible a un miembro y liberarlo cuando ya no lo use, para controlar quién utiliza cada casillero en cada momento.

**Why this priority**: Es el valor operativo central del módulo: saber qué miembro tiene qué casillero.

**Independent Test**: Se asigna un casillero disponible a un miembro y se verifica que pasa a "Ocupado" mostrando al miembro y la fecha; se libera y se verifica que vuelve a "Disponible" sin miembro; se intenta asignar un casillero ocupado y se verifica el rechazo.

**Acceptance Scenarios**:

1. **Given** que existe un casillero "Disponible", **When** el usuario lo asigna a un miembro registrado, **Then** el casillero pasa a "Ocupado", queda ligado al miembro con la fecha de asignación del día y se muestra una confirmación.
2. **Given** que existe un casillero "Ocupado", **When** el usuario lo libera tras confirmar la acción, **Then** el casillero vuelve a "Disponible", se elimina la asignación y se muestra una confirmación.
3. **Given** que un casillero está "Ocupado" o en "Mantenimiento", **When** el usuario intenta asignarlo, **Then** el sistema rechaza la operación con un mensaje claro y no modifica los datos.
4. **Given** que un miembro ya tiene un casillero asignado, **When** el usuario intenta asignarle un segundo casillero, **Then** el sistema rechaza la operación indicando qué casillero tiene actualmente.

---

### User Story 3 - Editar y eliminar casilleros (Priority: P3)

Como personal administrativo, quiero corregir los datos de un casillero, ponerlo en mantenimiento o eliminarlo del inventario, para mantener el inventario actualizado.

**Why this priority**: Tras la operación básica se necesita corregir errores, retirar casilleros dañados y reflejar mantenimientos.

**Independent Test**: Se edita la ubicación de un casillero, se cambia uno disponible a "Mantenimiento" y se elimina uno con confirmación, verificando en cada paso el listado.

**Acceptance Scenarios**:

1. **Given** que existe un casillero, **When** el usuario edita número, ubicación o estado y guarda, **Then** el sistema actualiza los datos, regresa al listado y muestra una confirmación.
2. **Given** que un casillero está "Ocupado", **When** el usuario intenta cambiarlo a "Mantenimiento" sin liberarlo antes, **Then** el sistema rechaza el cambio indicando que primero debe liberarse.
3. **Given** que existe un casillero, **When** el usuario solicita eliminarlo y confirma, **Then** el casillero desaparece del inventario y se muestra una confirmación. Si estaba ocupado, la eliminación se rechaza hasta que sea liberado.

---

### User Story 4 - Filtrar casilleros (Priority: P4)

Como personal administrativo, quiero filtrar el listado por estado, ubicación y miembro, para encontrar rápidamente un casillero libre o el casillero de un miembro.

**Why this priority**: Con muchos casilleros, localizar uno libre o el de un socio es la consulta más frecuente; no bloquea las historias previas.

**Independent Test**: Con casilleros en distintos estados y zonas, se aplican filtros individuales y combinados y se verifica que solo aparecen los coincidentes; se limpian los filtros y reaparece el listado completo.

**Acceptance Scenarios**:

1. **Given** que existen casilleros en distintos estados y ubicaciones, **When** el usuario selecciona estado y/o ubicación y/o miembro y aplica el filtro, **Then** el listado muestra solo los que cumplen todos los criterios y mantiene visibles los filtros aplicados.
2. **Given** una combinación de filtros sin coincidencias, **When** se muestran los resultados, **Then** el sistema muestra un mensaje claro y una acción para limpiar los filtros.

---

### Edge Cases

- ¿Qué ocurre al ver, editar, asignar, liberar o eliminar un casillero que no existe o ya fue eliminado? El sistema redirige al listado con un mensaje de registro no encontrado, sin fallos ni pantallas vacías.
- ¿Qué ocurre cuando se elimina un miembro que tenía un casillero asignado? El casillero se conserva y vuelve automáticamente a "Disponible" sin miembro asignado.
- ¿Qué pasa si un miembro está en estado `inactive` o `suspended`? No puede recibir una nueva asignación; solo miembros `active`.
- ¿Qué pasa con dos asignaciones simultáneas del mismo casillero? Solo una se concreta; la otra recibe el mensaje de casillero no disponible.
- ¿Cómo se tratan los textos con etiquetas o caracteres especiales? Se muestran siempre como texto plano.
- ¿Qué ocurre con números de casillero con espacios al inicio o final, o en distinto uso de mayúsculas? Se normaliza el espacio sobrante y la unicidad se evalúa sin distinguir mayúsculas.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El sistema MUST incluir una opción de navegación hacia el módulo "Casilleros" en el menú principal.
- **FR-002**: El sistema MUST mostrar el listado de todos los casilleros con: identificador, número, ubicación, estado, miembro asignado (o "—") y fecha de asignación.
- **FR-003**: El sistema MUST permitir registrar un casillero con: número (obligatorio, máximo 20 caracteres, único sin distinguir mayúsculas), ubicación (obligatoria, elegida del catálogo: `Zona A`, `Zona B`, `Vestidor Hombres`, `Vestidor Mujeres`, `Planta Alta`) y estado inicial (`Disponible` por defecto, o `Mantenimiento`). Un casillero nuevo no puede nacer `Ocupado`.
- **FR-004**: El sistema MUST validar de forma autoritativa antes de guardar (alta y edición) que los campos obligatorios no estén vacíos ni solo con espacios, que no se excedan longitudes máximas, que los valores de catálogos pertenezcan a las opciones válidas y que el número sea único.
- **FR-005**: Ante errores de validación, el sistema MUST permanecer en el formulario, mostrar mensajes descriptivos junto a cada campo inválido y preservar los valores introducidos.
- **FR-006**: El sistema MUST permitir editar número, ubicación y estado de un casillero, sin permitir pasar a `Mantenimiento` a un casillero `Ocupado` ni modificar su estado a `Ocupado` desde la edición (la ocupación solo se produce mediante asignación).
- **FR-007**: El sistema MUST permitir asignar un casillero `Disponible` a un miembro `active`, registrando la fecha de asignación y cambiando el estado a `Ocupado`.
- **FR-008**: El sistema MUST impedir que un miembro tenga más de un casillero asignado a la vez y que un casillero no `Disponible` sea asignado.
- **FR-009**: El sistema MUST permitir liberar un casillero `Ocupado` previa confirmación explícita, dejándolo `Disponible` y sin miembro ni fecha de asignación.
- **FR-010**: El sistema MUST permitir eliminar un casillero previa confirmación explícita y MUST rechazar la eliminación de un casillero `Ocupado`.
- **FR-011**: El sistema MUST permitir filtrar el listado por estado, ubicación y miembro asignado (individual o combinado), con una acción para restablecer los filtros.
- **FR-012**: Cuando se elimine un miembro con casillero asignado, el sistema MUST conservar el casillero y dejarlo `Disponible`.
- **FR-013**: El sistema MUST informar mediante mensajes visibles de éxito o error tras cada operación (creación, actualización, asignación, liberación, eliminación o registro inexistente).
- **FR-014**: El sistema MUST validar la existencia del casillero antes de mostrar un formulario o ejecutar cualquier operación, redirigiendo con mensaje de error si no existe.
- **FR-015**: El sistema MUST garantizar la consistencia de la asignación (estado, miembro y fecha siempre coherentes entre sí) incluso ante peticiones concurrentes.
- **FR-016**: El sistema MUST inicializar de forma reproducible un conjunto mínimo de casilleros de ejemplo (al menos 8, en al menos 3 ubicaciones y con estados variados, incluyendo uno ocupado por un miembro de ejemplo).
- **FR-017**: El sistema MUST mostrar todos los datos ingresados por el usuario como texto seguro.
- **FR-018**: Todas las operaciones MUST ejecutarse en el SERVIDOR (controlador y modelo) y el CLIENTE solo debe enviar peticiones HTTP y renderizar las respuestas, manteniendo el estilo arquitectónico Cliente-Servidor existente.

### Key Entities

- **Casillero**: Unidad de almacenamiento del gimnasio. Atributos: identificador, número (único), ubicación, estado (`Disponible`, `Ocupado`, `Mantenimiento`), referencia opcional al Miembro asignado, fecha de asignación (presente solo si está ocupado) y fecha de creación.
- **Miembro (entidad existente)**: Socio registrado. Un Miembro puede tener como máximo un Casillero asignado (`1:0..1`). Si el Miembro se elimina, el Casillero queda `Disponible`.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Un usuario puede registrar un casillero y asignarlo a un miembro en menos de 1 minuto.
- **SC-002**: El 100% de los envíos con datos faltantes, duplicados o fuera de catálogo se rechazan antes de guardarse, con mensajes específicos por campo.
- **SC-003**: El 100% de los intentos de asignar un casillero no disponible, o de asignar un segundo casillero a un mismo miembro, son rechazados sin alterar los datos.
- **SC-004**: En ningún momento existe un casillero `Ocupado` sin miembro, ni uno `Disponible` o en `Mantenimiento` con miembro asignado (0 estados incoherentes).
- **SC-005**: Un usuario localiza un casillero libre de una zona concreta en 2 interacciones o menos desde el listado.
- **SC-006**: El 100% de los casilleros de miembros eliminados quedan disponibles (0 asignaciones huérfanas).

## Assumptions

- Los usuarios son personal administrativo del gimnasio, con el mismo modelo de acceso abierto (sin login ni roles) que Miembros, Clases, Pagos y Rutinas.
- Un casillero es de uso asignado a un miembro de forma continua hasta su liberación; no se modelan reservas por horas ni por día.
- Fuera de alcance en esta versión: historial de asignaciones, cobro o tarifa por casillero, fecha de vencimiento de la asignación, candados o llaves, y notificaciones.
- Los catálogos de ubicación son fijos y se pueden ampliar en el futuro.
- La interfaz y los mensajes usan español y siguen la línea visual y la navegación del resto de la aplicación.
