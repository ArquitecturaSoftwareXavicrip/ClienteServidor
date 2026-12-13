# Feature Specification: Gestión de Rutinas de Ejercicios

**Feature Branch**: `001-exercise-routines`

**Created**: 2026-12-12

**Status**: Draft

**Input**: User description: "Módulo gestionar rutinas ejercicios (especificación completa estándar propuesta para revisión)"

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Consultar y crear rutinas de ejercicios (Priority: P1)

Como entrenador o personal administrativo del gimnasio, quiero consultar el catálogo de rutinas de ejercicios desde el menú principal y registrar nuevas rutinas con sus datos generales y asignación opcional a un miembro, para organizar los planes de entrenamiento disponibles en el gimnasio.

**Why this priority**: Es la funcionalidad central del módulo. Sin la posibilidad de listar y crear rutinas, no existe ningún plan de entrenamiento sobre el cual gestionar ejercicios, editar información o realizar búsquedas.

**Independent Test**: Se puede probar de forma independiente accediendo a la sección "Rutinas" desde el menú principal, verificando las rutinas visibles en el listado inicial, creando una nueva rutina con datos válidos y comprobando que aparece en el listado tras confirmar el registro, además de verificar que los datos inválidos muestran errores claros sin perder lo escrito.

**Acceptance Scenarios**:

1. **Given** que el usuario navega en la aplicación del gimnasio, **When** selecciona la opción "Rutinas" en la barra de navegación principal, **Then** visualiza el listado de rutinas registradas con su nombre, objetivo, nivel de dificultad, duración estimada, frecuencia semanal, miembro asignado (o "General"), cantidad de ejercicios incluidos y estado.
2. **Given** que el usuario está en el listado de rutinas y selecciona crear una nueva rutina, **When** completa nombre, objetivo, nivel de dificultad, duración estimada en minutos, frecuencia semanal, descripción opcional y miembro asignado opcional, y envía el formulario, **Then** la rutina queda registrada en estado "Activa", el sistema regresa al listado y muestra un mensaje de confirmación.
3. **Given** que el usuario intenta registrar una rutina con campos obligatorios vacíos o con una duración fuera de rango, **When** envía el formulario, **Then** el sistema rechaza el registro, permanece en el formulario mostrando mensajes de error específicos junto a los campos afectados y conserva los valores ingresados previamente.

---

### User Story 2 - Editar y eliminar rutinas de ejercicios (Priority: P2)

Como entrenador o personal administrativo del gimnasio, quiero actualizar la información, asignación o estado de una rutina existente, así como eliminar rutinas obsoletas previa confirmación, para mantener actualizado el catálogo de entrenamiento.

**Why this priority**: Tras crear rutinas, el personal necesita corregir errores de captura, reasignar planes entre miembros, desactivar rutinas temporales y depurar planes en desuso sin dejar datos inconsistentes.

**Independent Test**: Se puede probar de forma independiente seleccionando una rutina existente para editarla (cambiando su objetivo, miembro asignado o estado a "Inactiva"), verificando que los cambios persisten en el listado, y luego eliminando una rutina tras confirmar la acción y comprobando que ni la rutina ni sus ejercicios asociados permanecen en el sistema.

**Acceptance Scenarios**:

1. **Given** que existe al menos una rutina registrada, **When** el usuario accede a la opción de edición de esa rutina, modifica sus campos (incluido su estado entre "Activa" e "Inactiva" o la asignación/desasignación de miembro) y guarda los cambios, **Then** el sistema actualiza la información, vuelve al listado y muestra una notificación de actualización exitosa.
2. **Given** que el usuario edita una rutina e introduce datos inválidos (por ejemplo, nombre vacío o duración negativa), **When** intenta guardar, **Then** el sistema conserva los datos vigentes sin sobrescribirlos erróneamente y muestra los errores de validación correspondientes.
3. **Given** que existe una rutina con ejercicios asociados, **When** el usuario solicita eliminar la rutina y confirma la acción en el aviso de seguridad, **Then** el sistema elimina la rutina junto con todos sus ejercicios asociados, regresa al listado y muestra un mensaje de eliminación exitosa.

---

### User Story 3 - Gestionar los ejercicios de una rutina (Priority: P3)

Como entrenador del gimnasio, quiero acceder al detalle de una rutina para ver su lista ordenada de ejercicios y agregar, editar o eliminar ejercicios individuales con sus series, repeticiones o tiempo, descanso y notas técnicas, para definir con precisión el plan de trabajo de cada sesión.

**Why this priority**: Una rutina solo aporta valor práctico completo para el entrenamiento cuando detalla los ejercicios concretos que la componen y sus parámetros de ejecución.

**Independent Test**: Se puede probar de forma independiente abriendo el detalle de una rutina existente, agregando dos ejercicios con distinto orden, editando las series o el descanso de uno de ellos y eliminando el otro, verificando en cada paso que la información del detalle y el contador de ejercicios del listado general reflejan el estado real.

**Acceptance Scenarios**:

1. **Given** que existe una rutina registrada, **When** el usuario accede al detalle de la rutina desde el listado, **Then** visualiza los datos completos de la rutina y la lista de sus ejercicios ordenados por secuencia de ejecución (nombre, grupo muscular, series, repeticiones o duración, descanso en segundos, orden y notas técnicas).
2. **Given** que el usuario está en el detalle de una rutina, **When** completa el alta de un ejercicio con datos válidos (nombre, grupo muscular, series, repeticiones/duración, descanso opcional, orden y notas opcionales) y lo guarda, **Then** el ejercicio se incorpora en el orden correspondiente, el contador de ejercicios de la rutina aumenta y se muestra una confirmación.
3. **Given** que una rutina tiene ejercicios registrados, **When** el usuario edita los parámetros de un ejercicio (por ejemplo, cambia series o descanso) y guarda, **Then** los cambios se reflejan de inmediato en el detalle de la rutina sin alterar los demás ejercicios.
4. **Given** que una rutina tiene al menos un ejercicio, **When** el usuario elimina un ejercicio individual tras confirmar la acción, **Then** únicamente ese ejercicio desaparece de la rutina, conservándose intactos la rutina y el resto de sus ejercicios.

---

### User Story 4 - Filtrar rutinas por criterios clave (Priority: P4)

Como entrenador o personal administrativo del gimnasio, quiero filtrar el listado de rutinas por nivel de dificultad, estado y/o miembro asignado (incluyendo la opción "General" para rutinas sin miembro asignado), para localizar rápidamente los planes de entrenamiento pertinentes a un cliente o nivel específico.

**Why this priority**: A medida que crece el catálogo de rutinas generales y personalizadas, los filtros permiten encontrar información relevante en segundos sin afectar las operaciones principales ya cubiertas en P1–P3.

**Independent Test**: Se puede probar de forma independiente teniendo rutinas de distintos niveles, estados y miembros asignados, aplicando filtros individuales y combinados en el listado, verificando que solo se muestran las rutinas coincidentes y limpiando los filtros para recuperar el listado completo.

**Acceptance Scenarios**:

1. **Given** que existen rutinas de distintos niveles de dificultad, estados y asignaciones, **When** el usuario selecciona uno o más criterios de filtro (nivel de dificultad, estado y/o miembro asignado o la opción "General") y aplica la búsqueda, **Then** el listado muestra únicamente las rutinas que cumplen todos los criterios seleccionados y mantiene visibles los filtros aplicados.
2. **Given** que el usuario aplica una combinación de filtros sin coincidencias, **When** se muestran los resultados, **Then** el sistema presenta un mensaje claro indicando que no hay rutinas para esos criterios y ofrece una acción rápida para limpiar los filtros.

---

### Edge Cases

- ¿Qué ocurre cuando el usuario intenta ver el detalle, editar o eliminar una rutina o un ejercicio que no existe o ya fue eliminado? El sistema redirige al listado correspondiente mostrando un mensaje claro de registro no encontrado, sin fallos ni pantallas vacías.
- ¿Qué ocurre cuando se elimina un miembro del gimnasio que tenía una o más rutinas asignadas? Las rutinas asignadas a ese miembro se conservan en el catálogo pasando automáticamente a asignación "General" (sin miembro asignado), evitando la pérdida accidental de planes de entrenamiento.
- ¿Cómo maneja el sistema valores numéricos límite o inválidos? Rechaza duraciones menores a 1 o mayores a 300 minutos, cantidades de series menores a 1 o mayores a 50, tiempos de descanso negativos o mayores a 600 segundos, órdenes de ejecución menores a 1 y textos obligatorios compuestos únicamente por espacios en blanco.
- ¿Qué ocurre al consultar el detalle de una rutina recién creada sin ejercicios? El sistema muestra la ficha completa de la rutina, un contador de 0 ejercicios y un mensaje claro invitando a agregar el primer ejercicio.
- ¿Cómo se comporta la interfaz ante descripciones o notas técnicas extensas, o rutinas con muchos ejercicios? La visualización mantiene una distribución legible y ordenada sin truncar la información almacenada ni desbordar los controles de acción.
- ¿Qué ocurre si el usuario ingresa caracteres especiales o etiquetas de texto en nombres, descripciones o notas? El sistema los trata estrictamente como texto plano al mostrarlos, evitando cualquier interpretación no deseada de contenido.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El sistema MUST incluir una opción de navegación hacia el módulo "Rutinas" en el menú principal de la aplicación.
- **FR-002**: El sistema MUST mostrar un listado de todas las rutinas registradas con sus atributos resumidos: identificador, nombre, objetivo, nivel de dificultad, duración estimada en minutos, frecuencia semanal, miembro asignado (mostrando "General" cuando no tenga miembro asignado), cantidad total de ejercicios asociados y estado.
- **FR-003**: El sistema MUST permitir registrar una nueva rutina con los siguientes campos: nombre (obligatorio, máximo 100 caracteres), objetivo (obligatorio, elegido del catálogo: `Fuerza`, `Hipertrofia`, `Pérdida de peso`, `Resistencia`, `Flexibilidad`, `General`), nivel de dificultad (obligatorio, elegido entre: `Principiante`, `Intermedio`, `Avanzado`), duración estimada en minutos (obligatorio, número entero entre 1 y 300), frecuencia semanal sugerida (obligatorio, máximo 100 caracteres), miembro asignado (opcional, seleccionado de los miembros registrados), descripción (opcional) y estado inicial (`Activa` por defecto, con posibilidad de elegir `Inactiva`).
- **FR-004**: El sistema MUST validar de forma autoritativa antes de guardar (tanto en alta como en edición de rutinas y ejercicios) que los campos obligatorios no estén vacíos ni contengan solo espacios, que las longitudes máximas no se excedan, que los valores de catálogos cerrados pertenezcan a las opciones válidas y que los valores numéricos estén dentro de sus rangos permitidos.
- **FR-005**: Ante errores de validación en un formulario de rutina o ejercicio, el sistema MUST permanecer en la vista del formulario, mostrar mensajes descriptivos junto a cada campo inválido y preservar los valores introducidos por el usuario.
- **FR-006**: El sistema MUST permitir editar todos los datos de una rutina existente, incluyendo el cambio de estado entre `Activa` e `Inactiva`, la asignación a un miembro o la liberación de dicha asignación para volverla `General`.
- **FR-007**: El sistema MUST permitir eliminar una rutina existente previa confirmación explícita del usuario, eliminando automáticamente todos los ejercicios asociados a esa rutina en una operación consistente.
- **FR-008**: El sistema MUST ofrecer una vista de detalle para cada rutina donde se muestren todos sus datos generales y el listado de sus ejercicios ordenado por secuencia de ejecución.
- **FR-009**: El sistema MUST permitir agregar, editar y eliminar ejercicios individuales dentro de una rutina específica, gestionando los siguientes atributos por ejercicio: nombre del ejercicio (obligatorio, máximo 100 caracteres), grupo muscular (obligatorio, elegido del catálogo: `Pecho`, `Espalda`, `Piernas`, `Hombros`, `Brazos`, `Core`, `Cardio`, `Cuerpo completo`), series (obligatorio, número entero entre 1 y 50), repeticiones o tiempo por serie (obligatorio, máximo 50 caracteres, por ejemplo `"10-12"` o `"45 seg"`), tiempo de descanso en segundos (opcional, número entero entre 0 y 600), orden de ejecución (obligatorio, número entero mayor o igual a 1) y notas técnicas (opcional).
- **FR-010**: El sistema MUST requerir confirmación explícita antes de eliminar un ejercicio individual de una rutina y conservar intactos tanto la rutina como los demás ejercicios tras la eliminación.
- **FR-011**: El sistema MUST permitir filtrar el listado de rutinas por nivel de dificultad, estado y miembro asignado —incluyendo explícitamente la opción `"General"` para rutinas sin miembro asignado— (de forma individual o combinada), incluyendo una acción para restablecer todos los filtros al listado completo.
- **FR-012**: Cuando se elimine un miembro registrado que tenga rutinas asignadas, el sistema MUST conservar dichas rutinas convirtiéndolas en rutinas de catálogo general (sin miembro asignado).
- **FR-013**: El sistema MUST informar al usuario mediante mensajes visibles de éxito o error tras cada operación completada (creación, actualización, eliminación o consulta de registro inexistente).
- **FR-014**: El sistema MUST inicializar de forma reproducible un conjunto mínimo de rutinas de ejemplo con sus ejercicios correspondientes (al menos 3 rutinas representativas de distintos niveles y objetivos) para facilitar la demostración y verificación inmediata del módulo.
- **FR-015**: El sistema MUST validar la existencia de la rutina o del ejercicio solicitado antes de mostrar detalle, formulario de edición o ejecutar una actualización/eliminación, redirigiendo con un mensaje de error claro si el registro no existe.
- **FR-016**: El sistema MUST mostrar todos los datos ingresados por el usuario en las pantallas del módulo como texto seguro, evitando la interpretación de contenido no autorizado.

### Key Entities

- **Rutina de Ejercicios**: Representa un plan de entrenamiento estructurado. Atributos clave: identificador único, nombre, descripción, objetivo, nivel de dificultad, duración estimada en minutos, frecuencia semanal, estado (`Activa` o `Inactiva`), fecha de creación y referencia opcional al Miembro asignado. Se relaciona de uno a muchos (`1:N`) con Ejercicio de Rutina.
- **Ejercicio de Rutina**: Representa una actividad específica dentro de una rutina de entrenamiento. Atributos clave: identificador único, referencia obligatoria a la Rutina a la que pertenece, nombre del ejercicio, grupo muscular, número de series, repeticiones o duración por serie, descanso en segundos, orden de ejecución y notas técnicas. Depende del ciclo de vida de su Rutina padre.
- **Miembro (entidad existente)**: Representa a un socio registrado en el gimnasio. Una Rutina de Ejercicios puede asociarse opcionalmente a un Miembro existente (`N:1` opcional); si el Miembro se elimina, la Rutina permanece sin asignación.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Un usuario puede crear una rutina completa y agregar al menos 3 ejercicios en su detalle en menos de 2 minutos sin errores de navegación.
- **SC-002**: El 100% de los envíos con datos faltantes o fuera de rango (duración, series, descanso, orden o catálogos inválidos) son rechazados antes de guardarse, mostrando mensajes de error específicos por campo y conservando los datos válidos ingresados.
- **SC-003**: Los usuarios pueden localizar una rutina específica aplicando filtros por nivel, estado o miembro en 2 interacciones o menos desde el listado principal.
- **SC-004**: El 100% de las rutinas asignadas a un miembro permanecen disponibles como rutinas generales cuando dicho miembro es eliminado del sistema (0 pérdida de planes de entrenamiento).
- **SC-005**: Al eliminar una rutina que contiene ejercicios, el 100% de sus ejercicios asociados dejan de existir junto con ella (0 registros huérfanos).
- **SC-006**: Todas las operaciones de alta, edición y eliminación sobre rutinas y ejercicios reflejan el cambio de forma inmediata al recargar la vista correspondiente y muestran una notificación clara del resultado.

## Assumptions

- Los usuarios del módulo son el personal administrativo y los entrenadores del gimnasio, manteniendo el mismo modelo de acceso abierto (sin inicio de sesión ni roles diferenciados) que utilizan actualmente los módulos de Miembros, Clases y Pagos.
- Una rutina puede existir sin miembro asignado (rutina de catálogo "General") o asignada a un único miembro a la vez. Si varios miembros necesitan la misma rutina base, pueden duplicarse o utilizar la rutina general como referencia.
- El alcance de esta primera versión cubre la definición, asignación, filtrado y mantenimiento de rutinas y sus ejercicios; quedan fuera de alcance el registro histórico de entrenamientos realizados por fecha, el seguimiento de cargas/pesos levantados por sesión y la programación automática en calendario.
- Los ejercicios se administran directamente dentro de cada rutina y no requieren un catálogo maestro independiente de ejercicios reutilizables ni archivos multimedia (imágenes o videos) en esta versión.
- La interfaz, los mensajes de validación y los catálogos visibles utilizan el idioma español y mantienen la misma línea visual y estructura de navegación del resto de la aplicación.
