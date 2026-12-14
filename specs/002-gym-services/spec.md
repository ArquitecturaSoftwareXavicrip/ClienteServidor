# Feature Specification: Gestión de Servicios del Gimnasio

**Feature Branch**: `002-gym-services`

**Created**: 2026-12-14

**Status**: Draft

**Input**: User description: "Módulo Servicios (catálogo CRUD de servicios del gimnasio con categoría, precio, duración, estado y filtros + registro y gestión de solicitudes/servicios contratados por miembros)"

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Consultar y crear servicios del catálogo del gimnasio (Priority: P1)

Como administrador o personal de recepción del gimnasio, quiero consultar el catálogo de servicios adicionales que ofrece el gimnasio desde el menú principal y registrar nuevos servicios con su categoría, precio, duración, especialista responsable y estado, para mantener actualizada la oferta comercial disponible para los miembros.

**Why this priority**: Es la base funcional del módulo. Sin el catálogo de servicios creado y visible, no es posible administrar precios, filtrar la oferta ni registrar contrataciones de los miembros.

**Independent Test**: Se puede probar de forma independiente accediendo a la opción "Servicios" en el menú principal, verificando los servicios iniciales mostrados en el listado, registrando un nuevo servicio válido y comprobando que aparece de inmediato en el catálogo con sus datos completos y notificación de éxito; además de comprobar que envíos inválidos o con nombre duplicado muestran errores claros conservando lo digitado.

**Acceptance Scenarios**:

1. **Given** que el usuario navega en la aplicación del gimnasio, **When** selecciona la opción "Servicios" en la barra de navegación principal, **Then** visualiza el catálogo de servicios con su identificador, nombre, categoría, precio, duración estimada, especialista (o "-" si no aplica), cantidad de contrataciones registradas y estado (`Disponible` o `No disponible`).
2. **Given** que el usuario está en el listado de servicios y accede al formulario de creación, **When** ingresa un nombre único, categoría, precio unitario, duración en minutos, especialista opcional, descripción opcional y estado inicial (`Disponible`), y guarda, **Then** el servicio queda registrado, el sistema regresa al catálogo y muestra un mensaje de creación exitosa.
3. **Given** que el usuario intenta registrar un servicio con campos obligatorios vacíos, valores numéricos fuera de rango o un nombre que ya existe en el catálogo, **When** envía el formulario, **Then** el sistema rechaza el registro, permanece en el formulario mostrando errores específicos junto a los campos afectados y conserva los valores ingresados.

---

### User Story 2 - Editar y eliminar servicios del catálogo (Priority: P2)

Como administrador o personal de recepción del gimnasio, quiero modificar la información, el precio o la disponibilidad de un servicio existente, así como eliminar servicios sin historial de contrataciones previa confirmación, para mantener el catálogo fiel a la oferta vigente sin perder trazabilidad histórica.

**Why this priority**: Los precios, especialistas y disponibilidad cambian con frecuencia; al mismo tiempo, proteger los servicios ya contratados evita pérdida accidental de registros comerciales.

**Independent Test**: Se puede probar de forma independiente editando un servicio existente (modificando su precio o cambiando su estado a `No disponible`), verificando la persistencia y la validación de unicidad excluyendo el propio registro, eliminando un servicio sin contrataciones previa confirmación y comprobando que al intentar eliminar un servicio con contrataciones el sistema bloquea el borrado y sugiere marcarlo como `No disponible`.

**Acceptance Scenarios**:

1. **Given** que existe un servicio registrado en el catálogo, **When** el usuario accede a editarlo, actualiza su nombre, categoría, precio, duración, especialista, descripción o estado (`Disponible` / `No disponible`) y guarda, **Then** el sistema valida la información, actualiza el servicio, vuelve al listado y muestra una notificación de actualización exitosa.
2. **Given** que existe un servicio sin contrataciones registradas, **When** el usuario solicita eliminarlo y confirma la acción en el aviso de seguridad, **Then** el sistema elimina el servicio del catálogo, vuelve al listado y muestra una confirmación de eliminación.
3. **Given** que existe un servicio que ya tiene al menos una contratación registrada por un miembro, **When** el usuario intenta eliminar ese servicio y confirma la acción, **Then** el sistema impide la eliminación para proteger el historial, conserva el servicio intacto, regresa al listado y muestra un mensaje claro indicando que debe marcarse como `No disponible`.

---

### User Story 3 - Registrar y gestionar contrataciones de servicios por miembros (Priority: P3)

Como personal de recepción o entrenador del gimnasio, quiero abrir el detalle de un servicio para consultar su información completa y el historial de contrataciones de los miembros, así como registrar nuevas contrataciones, actualizar su estado o fecha y eliminar solicitudes puntuales, para llevar el control operativo de los servicios adquiridos por cada socio.

**Why this priority**: Conecta el catálogo de servicios con los miembros reales del gimnasio, aportando seguimiento comercial y operativo completo sin depender de módulos externos.

**Independent Test**: Se puede probar de forma independiente entrando al detalle de un servicio `Disponible`, registrando una contratación para un miembro (verificando que el monto se pre-sugiere con el precio vigente del servicio), editando el estado de `Pendiente` a `Confirmada` o `Completada`, eliminando una contratación previa confirmación y verificando que en un servicio marcado como `No disponible` no se permite registrar nuevas contrataciones.

**Acceptance Scenarios**:

1. **Given** que existe un servicio en el catálogo, **When** el usuario abre su detalle, **Then** visualiza la ficha completa del servicio (incluyendo descripción, especialista y estado) y la lista de contrataciones asociadas ordenadas por fecha más reciente (miembro, fecha, monto acordado, estado y notas).
2. **Given** que un servicio se encuentra en estado `Disponible`, **When** el usuario accede a registrar una nueva contratación, selecciona un miembro registrado, fecha del servicio, monto acordado (pre-rellenado con el precio actual del servicio), estado (`Pendiente`, `Confirmada`, `Completada`, `Cancelada`) y notas opcionales, y guarda, **Then** la contratación queda registrada, el contador del servicio en el catálogo aumenta y se muestra una notificación de éxito en el detalle.
3. **Given** que un servicio se encuentra en estado `No disponible`, **When** el usuario intenta abrir o enviar el registro de una nueva contratación para ese servicio, **Then** el sistema rechaza la operación mostrando un aviso claro de que el servicio no está disponible para nuevas contrataciones.
4. **Given** que existe una contratación registrada en el detalle de un servicio, **When** el usuario edita su estado, fecha, monto o notas, o la elimina previa confirmación, **Then** los cambios se reflejan de inmediato en el detalle y en el contador del servicio sin afectar otras contrataciones ni al servicio padre.

---

### User Story 4 - Filtrar servicios del catálogo por criterios clave (Priority: P4)

Como administrador o personal de recepción del gimnasio, quiero filtrar el listado de servicios por categoría, estado (`Disponible` / `No disponible`) y/o término de búsqueda por nombre o especialista, para localizar rápidamente un servicio específico cuando un miembro consulta precios o disponibilidad.

**Why this priority**: Mejora la agilidad de atención en recepción conforme crece el catálogo, complementando las operaciones principales ya resueltas en P1–P3.

**Independent Test**: Se puede probar de forma independiente teniendo servicios de distintas categorías y estados, aplicando filtros individuales y combinados en el catálogo, verificando que solo se muestran los servicios coincidentes y limpiando los filtros para restablecer el listado completo.

**Acceptance Scenarios**:

1. **Given** que existen servicios en distintas categorías y estados, **When** el usuario selecciona una categoría, un estado y/o escribe un texto de búsqueda (nombre o especialista) y aplica el filtro, **Then** el listado muestra únicamente los servicios que cumplen todos los criterios y mantiene visibles los valores seleccionados en la barra de filtros.
2. **Given** que el usuario aplica una combinación de filtros sin coincidencias, **When** se muestran los resultados, **Then** el sistema presenta un mensaje claro indicando que no hay servicios para esos criterios junto con una acción rápida para limpiar los filtros.

---

### Edge Cases

- ¿Qué ocurre cuando el usuario intenta ver el detalle, editar o eliminar un servicio o una contratación inexistente? El sistema regresa al listado correspondiente mostrando un mensaje claro de registro no encontrado, sin fallos ni pantallas vacías.
- ¿Qué ocurre cuando se intenta eliminar un servicio que posee contrataciones registradas? El sistema bloquea la eliminación para preservar el historial y notifica al usuario que puede cambiar su estado a `No disponible`.
- ¿Qué ocurre cuando se intenta contratar un servicio marcado como `No disponible`? El sistema impide crear nuevas contrataciones y muestra un mensaje informativo, permitiendo no obstante consultar, editar o completar las contrataciones históricas ya existentes.
- ¿Qué ocurre cuando se elimina un miembro del gimnasio que tenía contrataciones de servicios? Sus contrataciones asociadas se eliminan automáticamente junto con el miembro, manteniendo consistencia referencial y evitando registros huérfanos.
- ¿Cómo maneja el sistema valores límite o inválidos? Rechaza nombres de servicio duplicados (sin distinguir mayúsculas/minúsculas o espacios extremos), precios o montos acordados negativos o superiores a 10,000.00, duraciones menores a 5 o mayores a 480 minutos, fechas inválidas y campos obligatorios compuestos solo por espacios.
- ¿Qué ocurre si un servicio aún no tiene contrataciones registradas? En su detalle muestra un contador de 0 contrataciones y un mensaje invitando a registrar la primera contratación si está `Disponible`.
- ¿Qué ocurre si se ingresan caracteres especiales o etiquetas de texto en nombres, especialistas, descripciones o notas? El sistema los muestra estrictamente como texto plano seguro sin interpretarlos.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El sistema MUST incluir una opción de navegación hacia el módulo `"Servicios"` en el menú principal de la aplicación.
- **FR-002**: El sistema MUST mostrar un listado del catálogo de servicios con: identificador, nombre, categoría, precio unitario formateado, duración estimada en minutos, especialista asignado (o `"-"` si está vacío), cantidad total de contrataciones registradas y estado (`Disponible` o `No disponible`).
- **FR-003**: El sistema MUST permitir registrar un nuevo servicio con los campos: nombre (obligatorio, único, máximo 100 caracteres), categoría (obligatoria, elegida del catálogo: `Entrenamiento Personal`, `Nutrición`, `Fisioterapia`, `Bienestar y Spa`, `Evaluación Física`, `Otros`), precio unitario (obligatorio, valor numérico entre `0.00` y `10000.00`), duración en minutos (obligatoria, entero entre `5` y `480`), especialista/responsable (opcional, máximo 100 caracteres), descripción (opcional) y estado inicial (`Disponible` por defecto o `No disponible`).
- **FR-004**: El sistema MUST validar de forma autoritativa antes de guardar (tanto en alta como en edición de servicios y contrataciones) la obligatoriedad de campos, longitudes máximas, pertenencia a catálogos cerrados, rangos numéricos permitidos, validez de fechas y unicidad del nombre del servicio (excluyendo el propio servicio al editar).
- **FR-005**: Ante errores de validación en cualquier formulario de servicio o contratación, el sistema MUST permanecer en la vista del formulario, mostrar mensajes descriptivos junto a cada campo inválido y preservar los valores digitados por el usuario.
- **FR-006**: El sistema MUST permitir editar todos los datos de un servicio existente, incluido el cambio de estado entre `Disponible` y `No disponible`, sin alterar retroactivamente el monto acordado de las contrataciones previamente registradas.
- **FR-007**: El sistema MUST permitir eliminar un servicio sin contrataciones asociadas previa confirmación explícita del usuario; si el servicio tiene al menos una contratación registrada, MUST rechazar el borrado mostrando un mensaje informativo que sugiera desactivarlo (`No disponible`).
- **FR-008**: El sistema MUST ofrecer una vista de detalle para cada servicio mostrando todos sus atributos completos y la lista de contrataciones asociadas ordenadas de la más reciente a la más antigua.
- **FR-009**: El sistema MUST permitir registrar nuevas contrataciones de un servicio únicamente cuando el servicio esté en estado `Disponible`, gestionando: miembro contratante (obligatorio, seleccionado de los miembros registrados), fecha del servicio (obligatoria), monto acordado (obligatorio, numérico entre `0.00` y `10000.00`, pre-sugerido con el precio vigente del servicio), estado de la contratación (obligatorio, catálogo cerrado: `Pendiente`, `Confirmada`, `Completada`, `Cancelada`) y notas adicionales (opcional).
- **FR-010**: El sistema MUST permitir editar el miembro, fecha del servicio, monto acordado, estado y notas de una contratación existente dentro del detalle del servicio.
- **FR-011**: El sistema MUST permitir eliminar una contratación individual previa confirmación explícita, conservando intactos el servicio padre y las demás contrataciones.
- **FR-012**: El sistema MUST permitir filtrar el catálogo de servicios por categoría, estado (`Disponible` / `No disponible`) y búsqueda por texto (coincidencia parcial en nombre del servicio o especialista, sin distinguir mayúsculas/minúsculas), de manera individual o combinada, e incluir una acción para limpiar los filtros.
- **FR-013**: Cuando se elimine un miembro registrado que tenga contrataciones de servicios, el sistema MUST eliminar automáticamente sus contrataciones asociadas para preservar la integridad referencial sin dejar registros huérfanos.
- **FR-014**: El sistema MUST informar al usuario mediante mensajes visibles de éxito o error tras cada operación (creación, actualización, eliminación, bloqueo por servicio con contrataciones o intento de contratar un servicio no disponible).
- **FR-015**: El sistema MUST inicializar de forma reproducible un conjunto mínimo de servicios de ejemplo (al menos 4 servicios representativos de distintas categorías) y al menos 2 contrataciones de ejemplo asociadas a miembros existentes para verificación inmediata.
- **FR-016**: El sistema MUST validar la existencia del servicio o de la contratación solicitada antes de mostrar el detalle, formulario de edición o ejecutar actualización/eliminación, regresando al listado con un mensaje claro de registro no encontrado si no existe.
- **FR-017**: El sistema MUST presentar todos los datos ingresados por el usuario en las pantallas del módulo estrictamente como texto seguro, evitando la interpretación de contenido no autorizado.

### Key Entities

- **Servicio del Gimnasio**: Representa una prestación o servicio adicional ofrecido en el gimnasio. Atributos clave: identificador único, nombre único, categoría, precio unitario, duración estimada en minutos, especialista/responsable, descripción, estado (`Disponible` o `No disponible`) y fecha de creación. Se relaciona de uno a muchos (`1:N`) con Contratación de Servicio.
- **Contratación de Servicio**: Representa la solicitud o adquisición de un servicio específico por parte de un miembro. Atributos clave: identificador único, referencia obligatoria al Servicio, referencia obligatoria al Miembro, fecha del servicio, monto acordado, estado (`Pendiente`, `Confirmada`, `Completada`, `Cancelada`), notas y fecha de registro.
- **Miembro (entidad existente)**: Socio registrado en el gimnasio vinculado a cada Contratación de Servicio (`1:N`).

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Un usuario puede registrar un nuevo servicio en el catálogo y asociarle una contratación de un miembro existente en menos de 2 minutos sin errores de navegación.
- **SC-002**: El 100% de los envíos con campos obligatorios vacíos, nombres de servicio duplicados, fechas inválidas o valores numéricos fuera de rango son rechazados antes de guardarse, mostrando mensajes específicos por campo y conservando lo ingresado.
- **SC-003**: Los usuarios pueden localizar un servicio específico usando filtros por categoría, estado o búsqueda de texto en 2 interacciones o menos desde el catálogo.
- **SC-004**: El 100% de los intentos de eliminar un servicio que posee contrataciones registradas son bloqueados de forma segura, preservando el historial comercial completo (0 pérdidas accidentales).
- **SC-005**: El 100% de los intentos de registrar nuevas contrataciones en un servicio marcado como `No disponible` son rechazados con un aviso claro.
- **SC-006**: Todas las operaciones de alta, edición y eliminación sobre servicios y contrataciones reflejan el resultado inmediatamente al recargar la vista y muestran una notificación clara.

## Assumptions

- Los usuarios del módulo operan con el modelo de acceso abierto vigente en esta rama (`002-gym-services`); el control de autenticación, usuarios y roles se implementará de forma aislada en la rama `003-access-management` y se integrará posteriormente al unificar en `main`.
- El precio del servicio funciona como tarifa de referencia al momento de crear una contratación; cambios posteriores en el precio del servicio no modifican contrataciones pasadas ya registradas.
- En esta versión no se gestionan horarios por bloques de calendario, control de aforo por especialista ni facturación electrónica; las contrataciones se registran por fecha y estado operativo.
- La interfaz, los catálogos y los mensajes utilizan el idioma español manteniendo coherencia visual y de navegación con los módulos existentes.
