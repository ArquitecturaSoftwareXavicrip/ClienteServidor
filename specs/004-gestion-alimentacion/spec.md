# Feature Specification: Gestión de Alimentación (Dieta Semanal)

**Feature Branch**: `004-gestion-alimentacion`

**Created**: 2026-12-14

**Status**: Draft

**Input**: User description: "Módulo gestionar alimentación - dieta semanal (especificación completa estándar propuesta para revisión)"

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Consultar y crear planes de alimentación (Priority: P1)

Como nutricionista, entrenador o personal administrativo del gimnasio, quiero consultar el catálogo de planes de alimentación desde el menú principal y crear nuevos planes con su objetivo, calorías diarias objetivo y asignación opcional a un miembro, para organizar las dietas semanales que ofrece el gimnasio.

**Why this priority**: Sin planes registrados no existe una dieta semanal que detallar, editar o filtrar. Es la base del módulo.

**Independent Test**: Se accede a "Alimentación" desde el menú, se verifican los planes iniciales, se crea un plan con datos válidos y se comprueba que aparece en el listado; se envía un formulario inválido y se verifica que se muestran errores sin perder lo escrito.

**Acceptance Scenarios**:

1. **Given** que el usuario navega en la aplicación, **When** selecciona "Alimentación" en la barra principal, **Then** ve el listado de planes con nombre, objetivo, calorías diarias objetivo, miembro asignado (o "General"), cantidad de comidas registradas y estado.
2. **Given** que el usuario elige crear un plan, **When** completa nombre, objetivo, calorías diarias objetivo, descripción opcional, miembro opcional y estado, y envía el formulario, **Then** el plan queda registrado, el sistema regresa al listado y muestra una confirmación.
3. **Given** que el usuario envía un plan con campos obligatorios vacíos o calorías fuera de rango, **When** envía el formulario, **Then** el sistema rechaza el registro, permanece en el formulario con errores junto a los campos afectados y conserva los valores ingresados.

---

### User Story 2 - Editar y eliminar planes de alimentación (Priority: P2)

Como personal del gimnasio, quiero actualizar la información, asignación o estado de un plan, y eliminar planes obsoletos previa confirmación, para mantener actualizado el catálogo.

**Why this priority**: Tras crear planes hay que corregir errores, reasignarlos, desactivarlos y depurar los que ya no se usan.

**Independent Test**: Se edita un plan (objetivo, miembro, estado `Inactivo`), se verifican los cambios en el listado y se elimina un plan con confirmación comprobando que desaparecen también sus comidas.

**Acceptance Scenarios**:

1. **Given** que existe un plan, **When** el usuario lo edita (incluido estado y asignación/desasignación de miembro) y guarda, **Then** el sistema actualiza la información, regresa al listado y confirma.
2. **Given** que el usuario edita un plan con datos inválidos, **When** intenta guardar, **Then** el sistema no sobrescribe los datos vigentes y muestra los errores de validación.
3. **Given** que un plan tiene comidas registradas, **When** el usuario confirma su eliminación, **Then** el sistema elimina el plan y todas sus comidas, regresa al listado y confirma.

---

### User Story 3 - Gestionar la dieta semanal de un plan (Priority: P3)

Como nutricionista o entrenador, quiero abrir el detalle de un plan y ver la dieta organizada por días de la semana y tipos de comida, y agregar, editar o eliminar comidas individuales con sus alimentos y calorías, para definir con precisión qué debe comer el miembro cada día.

**Why this priority**: Un plan solo aporta valor práctico cuando detalla qué se come en cada momento del día durante la semana.

**Independent Test**: Se abre el detalle de un plan, se agrega una comida en un día y tipo libres, se intenta repetir el mismo día y tipo, se edita otra comida y se elimina una, verificando el cuadro semanal y los totales calóricos tras cada paso.

**Acceptance Scenarios**:

1. **Given** que existe un plan, **When** el usuario abre su detalle, **Then** ve los datos del plan y un cuadro semanal con los 7 días (Lunes a Domingo), cada uno con sus comidas ordenadas por momento del día (Desayuno, Media mañana, Almuerzo, Merienda, Cena) y el total de calorías de cada día.
2. **Given** que el usuario está en el detalle, **When** agrega una comida con día, tipo, descripción de alimentos, calorías opcionales y notas opcionales, **Then** la comida aparece en su día y posición, el total calórico del día se actualiza y se muestra una confirmación.
3. **Given** que ya existe una comida para un día y tipo, **When** el usuario intenta registrar otra con el mismo día y tipo en ese plan, **Then** el sistema la rechaza indicando que ese momento ya está cubierto y sugiere editar la existente.
4. **Given** que existe una comida, **When** el usuario la edita y guarda, **Then** los cambios se reflejan en el cuadro semanal sin alterar las demás comidas.
5. **Given** que existe una comida, **When** el usuario la elimina tras confirmar, **Then** solo esa comida desaparece y el resto del plan permanece intacto.

---

### User Story 4 - Filtrar planes de alimentación (Priority: P4)

Como personal del gimnasio, quiero filtrar los planes por objetivo, estado y miembro asignado (incluida la opción "General"), para localizar rápidamente el plan pertinente.

**Why this priority**: Con un catálogo creciente, encontrar el plan de un socio o de un objetivo concreto es la consulta más frecuente; no bloquea las historias previas.

**Independent Test**: Con planes de distintos objetivos, estados y miembros, se aplican filtros individuales y combinados y se verifica que solo aparecen los coincidentes; se limpian y reaparece el listado completo.

**Acceptance Scenarios**:

1. **Given** que existen planes variados, **When** el usuario aplica uno o más filtros, **Then** el listado muestra solo los planes que cumplen todos los criterios y mantiene visibles los filtros aplicados.
2. **Given** una combinación sin coincidencias, **When** se muestran los resultados, **Then** el sistema muestra un mensaje claro y una acción para limpiar los filtros.

---

### Edge Cases

- ¿Qué ocurre al ver, editar o eliminar un plan o una comida que no existe o ya fue eliminada? El sistema redirige al listado (o al detalle del plan, si solo falta la comida) con un mensaje de registro no encontrado.
- ¿Qué ocurre cuando se elimina un miembro con planes asignados? Los planes se conservan y pasan a "General" (sin miembro asignado).
- ¿Cómo se tratan valores límite? Se rechazan calorías diarias objetivo fuera de 500–10000, calorías de una comida fuera de 0–5000, día o tipo de comida fuera de los catálogos, y textos obligatorios compuestos solo por espacios.
- ¿Qué ocurre con un plan recién creado sin comidas? El detalle muestra los 7 días vacíos, total de 0 kcal y un mensaje que invita a agregar la primera comida.
- ¿Qué ocurre si las calorías registradas de un día superan o quedan por debajo de la meta del plan? El detalle muestra el total del día junto a la meta como dato informativo; no bloquea el guardado.
- ¿Cómo se tratan textos con etiquetas o caracteres especiales? Se muestran siempre como texto plano.
- ¿Qué ocurre ante dos altas simultáneas de la misma comida (mismo plan, día y tipo)? Solo una se guarda; la otra recibe el mensaje de momento ya cubierto.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El sistema MUST incluir una opción de navegación hacia el módulo "Alimentación" en el menú principal.
- **FR-002**: El sistema MUST mostrar el listado de planes con: identificador, nombre, objetivo, calorías diarias objetivo, miembro asignado (o "General"), cantidad de comidas y estado.
- **FR-003**: El sistema MUST permitir registrar un plan con: nombre (obligatorio, máximo 100 caracteres), objetivo (obligatorio, del catálogo `Pérdida de peso`, `Ganancia muscular`, `Mantenimiento`, `Definición`, `Salud general`), calorías diarias objetivo (obligatorio, entero entre 500 y 10000), miembro asignado (opcional, entre los miembros registrados), descripción (opcional) y estado (`Activo` por defecto o `Inactivo`).
- **FR-004**: El sistema MUST validar de forma autoritativa antes de guardar (altas y ediciones de planes y comidas) que los obligatorios no estén vacíos ni solo con espacios, que no se excedan longitudes, que los catálogos sean válidos y que los números estén en rango.
- **FR-005**: Ante errores de validación, el sistema MUST permanecer en el formulario, mostrar mensajes descriptivos junto a cada campo inválido y preservar lo ingresado.
- **FR-006**: El sistema MUST permitir editar todos los datos de un plan, incluido el estado y la asignación o liberación de miembro.
- **FR-007**: El sistema MUST permitir eliminar un plan previa confirmación explícita, eliminando junto con él todas sus comidas.
- **FR-008**: El sistema MUST ofrecer una vista de detalle de cada plan con sus datos y un cuadro semanal de Lunes a Domingo, con las comidas de cada día ordenadas por momento del día (Desayuno, Media mañana, Almuerzo, Merienda, Cena) y el total de calorías por día comparado con la meta del plan.
- **FR-009**: El sistema MUST permitir agregar, editar y eliminar comidas dentro de un plan con: día de la semana (obligatorio, `Lunes` a `Domingo`), tipo de comida (obligatorio, del catálogo `Desayuno`, `Media mañana`, `Almuerzo`, `Merienda`, `Cena`), descripción de alimentos (obligatoria, máximo 500 caracteres), calorías (opcional, entero entre 0 y 5000) y notas (opcional).
- **FR-010**: El sistema MUST impedir más de una comida por combinación de plan, día y tipo, tanto en altas como en ediciones, incluso ante peticiones simultáneas.
- **FR-011**: El sistema MUST requerir confirmación explícita antes de eliminar una comida y conservar intactos el plan y las demás comidas.
- **FR-012**: El sistema MUST permitir filtrar el listado por objetivo, estado y miembro asignado (incluida la opción `General`), individual o combinadamente, con una acción para restablecer los filtros.
- **FR-013**: Cuando se elimine un miembro con planes asignados, el sistema MUST conservar los planes como "General".
- **FR-014**: El sistema MUST informar mediante mensajes visibles el resultado de cada operación (creación, actualización, eliminación o registro inexistente).
- **FR-015**: El sistema MUST validar la existencia del plan o de la comida antes de mostrar detalle o formulario o de ejecutar cualquier operación, redirigiendo con un mensaje claro si no existe.
- **FR-016**: El sistema MUST inicializar de forma reproducible al menos 3 planes de ejemplo de distintos objetivos, con comidas para varios días, de modo que el cuadro semanal pueda verificarse de inmediato.
- **FR-017**: El sistema MUST mostrar todos los datos ingresados como texto seguro.
- **FR-018**: Todas las operaciones MUST ejecutarse en el SERVIDOR (controlador y modelo); el CLIENTE solo envía peticiones HTTP y renderiza las respuestas, manteniendo el estilo arquitectónico Cliente-Servidor existente.

### Key Entities

- **Plan de Alimentación**: Dieta semanal. Atributos: identificador, nombre, descripción, objetivo, calorías diarias objetivo, estado (`Activo`/`Inactivo`), fecha de creación y referencia opcional al Miembro. Relación `1:N` con Comida del Plan.
- **Comida del Plan**: Una comida concreta de un día. Atributos: identificador, referencia obligatoria al Plan, día de la semana, tipo de comida, descripción de alimentos, calorías opcionales y notas. Única por plan, día y tipo. Depende del ciclo de vida del Plan.
- **Miembro (entidad existente)**: Un Plan se asocia opcionalmente a un Miembro (`N:1` opcional); si el Miembro se elimina, el Plan permanece sin asignación.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Un usuario puede crear un plan y completar al menos 5 comidas de un día en menos de 3 minutos.
- **SC-002**: El 100% de los envíos con datos faltantes o fuera de rango se rechazan antes de guardarse, con mensajes específicos por campo y conservando lo ingresado.
- **SC-003**: El 100% de los intentos de registrar una segunda comida para el mismo plan, día y tipo se rechazan, sin crear duplicados (0 duplicados en el sistema).
- **SC-004**: El total de calorías mostrado por día coincide en el 100% de los casos con la suma de las comidas registradas ese día.
- **SC-005**: Un usuario localiza un plan por objetivo, estado o miembro en 2 interacciones o menos desde el listado.
- **SC-006**: El 100% de los planes de un miembro eliminado permanecen disponibles como "General" y el 100% de las comidas de un plan eliminado dejan de existir (0 planes ni comidas perdidos o huérfanos indebidamente).

## Assumptions

- Los usuarios son nutricionistas, entrenadores y personal administrativo, con el mismo acceso abierto (sin login ni roles) que los demás módulos.
- Un plan es una semana tipo que se repite; no se modelan fechas de inicio y fin ni semanas distintas dentro de un mismo plan.
- Un miembro puede tener varios planes (por ejemplo, uno activo y otros históricos o inactivos); no se limita a uno activo por miembro en esta versión.
- Cada momento del día admite una sola entrada de texto libre con los alimentos; no hay catálogo de alimentos ni cálculo automático de calorías o macronutrientes.
- Fuera de alcance: macronutrientes (proteínas, carbohidratos, grasas), alergias y restricciones médicas, recetas, listas de compras, registro de cumplimiento diario y envío de la dieta por correo.
- Los catálogos de objetivo y tipo de comida son fijos y se pueden ampliar en el futuro.
- La interfaz y los mensajes usan español y siguen la línea visual y la navegación del resto de la aplicación.
