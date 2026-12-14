# Feature Specification: Gestión de Accesos (Inicio de Sesión, Usuarios y Roles)

**Feature Branch**: `005-access-management`

**Created**: 2026-12-14

**Status**: Draft

**Input**: User description: "Módulo gestiona accesos (login, usuarios, roles con permisos por módulo: Administrador, Entrenador, Recepcionista)"

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Inicio y cierre de sesión con protección de acceso (Priority: P1)

Como usuario del personal del gimnasio (administrador, entrenador o recepcionista), quiero iniciar sesión con mi correo electrónico y contraseña, y poder cerrar mi sesión de forma segura al finalizar, para garantizar que solo personal autorizado acceda al sistema de gestión del gimnasio.

**Why this priority**: Es la puerta de entrada y el pilar fundamental de seguridad del módulo. Sin autenticación activa y cierre de sesión, los controles de usuarios y permisos por rol carecen de efecto.

**Independent Test**: Se puede probar de forma independiente intentando abrir cualquier sección del sistema sin haber iniciado sesión (verificando redirección a la pantalla de acceso), iniciando sesión con credenciales válidas de un usuario activo, verificando la entrada al primer módulo autorizado y cerrando sesión para confirmar que el acceso vuelve a quedar restringido.

**Acceptance Scenarios**:

1. **Given** que un visitante no tiene una sesión activa, **When** intenta ingresar a cualquier pantalla operativa del sistema, **Then** el sistema bloquea el acceso y lo redirige a la pantalla de inicio de sesión mostrando un aviso claro de que debe autenticarse.
2. **Given** que un usuario activo está en la pantalla de inicio de sesión, **When** ingresa su correo electrónico y contraseña correctos (y su rol está activo) y envía el formulario, **Then** el sistema inicia su sesión, registra la fecha y hora de último acceso y lo dirige a su primer módulo autorizado.
3. **Given** que un usuario ingresa credenciales incorrectas o pertenece a una cuenta o rol inactivo, **When** intenta iniciar sesión, **Then** el sistema rechaza el acceso mostrando un mensaje claro (sin revelar detalles sensibles en credenciales incorrectas), mantiene visible el correo ingresado y nunca rellena ni expone la contraseña.
4. **Given** que un usuario tiene una sesión iniciada, **When** selecciona "Cerrar sesión", **Then** el sistema finaliza la sesión por completo, redirige a la pantalla de inicio de sesión con una confirmación de cierre exitoso y bloquea la vuelta a pantallas protegidas tras recargar.

---

### User Story 2 - Control de acceso basado en roles y navegación adaptada (Priority: P2)

Como usuario autenticado del gimnasio, quiero ver en la barra de navegación únicamente los módulos que corresponden a mi rol junto con mi nombre y rol actual, y que el sistema bloquee cualquier intento de acceso directo a módulos no autorizados, para operar de forma ordenada y segura según mis funciones.

**Why this priority**: Una vez autenticado el usuario, el sistema debe aplicar el principio de mínimo privilegio tanto en la interfaz visible como en la validación del lado del servidor para cada petición.

**Independent Test**: Se puede probar de forma independiente iniciando sesión con un usuario de rol `Entrenador` y otro de rol `Recepcionista`, verificando que cada uno visualiza distintos enlaces en el menú principal, que al intentar ingresar manualmente a una sección prohibida (por ejemplo `Usuarios` o `Pagos` para `Entrenador`) el sistema bloquea la acción con un mensaje de acceso denegado, y que el `Administrador` conserva acceso completo a todos los módulos del sistema.

**Acceptance Scenarios**:

1. **Given** que un usuario ha iniciado sesión con un rol específico (por ejemplo, `Entrenador` o `Recepcionista`), **When** visualiza cualquier pantalla del sistema, **Then** la barra superior muestra su nombre completo, su rol, el botón "Cerrar sesión" y exclusivamente los enlaces de los módulos permitidos para su rol.
2. **Given** que un usuario autenticado intenta abrir directamente una dirección correspondiente a un módulo no autorizado para su rol, **When** realiza la petición, **Then** el sistema deniega la operación en el servidor y lo redirige a un módulo autorizado mostrando un aviso visible de permiso insuficiente.
3. **Given** que un usuario tiene asignado el rol `Administrador`, **When** navega por el sistema (incluidos módulos existentes o nuevos integrados al sistema), **Then** tiene acceso total a todos los módulos operativos y administrativos sin bloqueos.

---

### User Story 3 - Gestión de usuarios del sistema (Priority: P3)

Como `Administrador` del gimnasio, quiero listar, crear, editar (incluyendo asignación de rol, estado y cambio opcional de contraseña) y eliminar usuarios del sistema previa confirmación, para administrar las cuentas del personal que trabaja en el gimnasio sin comprometer la continuidad operativa.

**Why this priority**: Permite dar de alta nuevos entrenadores o recepcionistas, actualizar sus roles o desactivar cuentas cuando un colaborador deja el gimnasio, manteniendo protegida la cuenta administradora principal.

**Independent Test**: Se puede probar de forma independiente iniciando sesión como `Administrador`, accediendo al módulo `"Usuarios"`, creando un nuevo usuario con contraseña válida y rol activo, verificando que puede iniciar sesión con esa cuenta, editando el usuario sin rellenar contraseña (confirmando que conserva su contraseña anterior), y comprobando que el sistema impide auto-eliminarse, auto-desactivarse o dejar el sistema sin al menos un `Administrador` activo.

**Acceptance Scenarios**:

1. **Given** que el usuario autenticado tiene rol `Administrador`, **When** accede al módulo `"Usuarios"`, **Then** visualiza el listado de cuentas con identificador, nombre completo, correo electrónico, rol asignado, estado (`Activo`/`Inactivo`), último acceso y acciones de edición y eliminación.
2. **Given** que el `Administrador` está en el formulario de creación de usuario, **When** ingresa nombre, correo único, contraseña (mínimo 8 caracteres) y confirmación coincidente, selecciona un rol activo y estado, y guarda, **Then** el sistema almacena la contraseña de forma segura (no legible en texto plano), crea el usuario y regresa al listado con confirmación de éxito.
3. **Given** que el `Administrador` edita un usuario existente, **When** deja los campos de contraseña vacíos y modifica otros datos (nombre, correo, rol o estado), **Then** el sistema actualiza los datos modificados y conserva intacta la contraseña previa del usuario; si ingresa nueva contraseña, exige confirmación coincidente y longitud mínima de 8 caracteres.
4. **Given** que el `Administrador` intenta eliminar o desactivar su propia cuenta en sesión, o intenta eliminar, desactivar o cambiar de rol al último `Administrador` activo del sistema, **When** envía la solicitud, **Then** el sistema rechaza la operación mostrando un mensaje explicativo y preserva al menos una cuenta `Administrador` activa.

---

### User Story 4 - Gestión de roles con permisos por módulo y filtrado de usuarios (Priority: P4)

Como `Administrador` del gimnasio, quiero administrar los roles del sistema definiendo su nombre, descripción, estado y los módulos a los que tiene acceso, así como filtrar la lista de usuarios por rol, estado o texto de búsqueda, para adaptar los niveles de acceso y localizar cuentas rápidamente.

**Why this priority**: Brinda flexibilidad para crear o ajustar perfiles de acceso (como `Recepcionista`, `Entrenador` o nuevos roles) y facilita la administración cuando crece el equipo de trabajo.

**Independent Test**: Se puede probar de forma independiente entrando como `Administrador` al módulo `"Roles"`, creando un nuevo rol con un subconjunto específico de módulos, asignándolo a un usuario y comprobando que sus menús y permisos obedecen exactamente a esa configuración; además de verificar que no se puede eliminar ni desactivar el rol `Administrador` ni eliminar roles con usuarios asignados, y que los filtros de `"Usuarios"` permiten buscar por rol, estado y nombre/correo.

**Acceptance Scenarios**:

1. **Given** que el `Administrador` accede al módulo `"Roles"`, **When** consulta el listado, **Then** visualiza cada rol con su nombre, descripción, cantidad de módulos habilitados, cantidad de usuarios asignados, estado (`Activo`/`Inactivo`) y acciones disponibles.
2. **Given** que el `Administrador` crea o edita un rol personalizado, **When** define un nombre único, descripción, selecciona al menos un módulo permitido del catálogo disponible y guarda, **Then** los usuarios con ese rol pasan a tener acceso únicamente a los módulos configurados (tras validar en el servidor cada petición).
3. **Given** que el `Administrador` intenta eliminar un rol que tiene usuarios asignados, o intenta eliminar o desactivar el rol `Administrador`, **When** ejecuta la acción, **Then** el sistema bloquea la operación con un mensaje claro explicando la restricción.
4. **Given** que el `Administrador` está en el listado de `"Usuarios"`, **When** aplica filtros por rol, estado y/o texto de búsqueda (nombre o correo) o pulsa limpiar filtros, **Then** visualiza únicamente las cuentas coincidentes o recupera la lista completa sin errores.

---

### Edge Cases

- ¿Qué ocurre si un usuario tiene una sesión abierta y entretanto un `Administrador` desactiva su cuenta, desactiva su rol o cambia los permisos de su rol? En su siguiente petición al servidor, el sistema detecta que su cuenta o rol ya no están activos (o que perdió permiso sobre el módulo solicitado), cerrando la sesión si fue desactivado o denegando el acceso si perdió permiso.
- ¿Qué ocurre cuando se intenta iniciar sesión con un usuario inactivo o cuyo rol fue marcado como inactivo? El sistema rechaza el inicio de sesión mostrando un aviso claro de cuenta o perfil inactivo.
- ¿Qué ocurre al editar un rol si otro usuario en sesión tiene ese rol y se le retira acceso a un módulo? El cambio de permisos aplica inmediatamente en las validaciones del servidor sin esperar a que cierre sesión.
- ¿Cómo maneja el sistema correos electrónicos o nombres de rol duplicados con distinta capitalización (por ejemplo, `admin@gimnasio.com` y `ADMIN@gimnasio.com`)? Los considera duplicados y rechaza el registro o actualización con un error específico en el campo correspondiente.
- ¿Qué ocurre si un usuario intenta acceder a la pantalla de inicio de sesión estando ya autenticado? El sistema lo redirige directamente a su primer módulo autorizado sin pedirle credenciales nuevamente.
- ¿Qué ocurre si en el listado de usuarios o roles se intenta consultar, editar o eliminar un identificador inexistente? El sistema redirige al listado correspondiente mostrando un mensaje claro de registro no encontrado.
- ¿Qué ocurre si se ingresan caracteres especiales o etiquetas en nombres completos, descripciones o filtros? El sistema los presenta estrictamente como texto plano seguro sin interpretarlos.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El sistema MUST proteger todas las funcionalidades operativas y administrativas exigiendo una sesión autenticada válida; toda petición sin sesión activa hacia un módulo protegido MUST redirigirse a la pantalla de inicio de sesión.
- **FR-002**: El sistema MUST ofrecer una pantalla de inicio de sesión con correo electrónico y contraseña, y una acción visible de cierre de sesión para usuarios autenticados que invalide completamente la sesión vigente.
- **FR-003**: Al autenticar credenciales, el sistema MUST verificar que el usuario exista, esté en estado `Activo`, pertenezca a un rol en estado `Activo` y su contraseña coincida con la credencial cifrada de forma irreversible almacenada; ante fallo, MUST mostrar un mensaje de error claro preservando el correo ingresado y nunca la contraseña.
- **FR-004**: El sistema MUST actualizar la fecha y hora de último acceso del usuario cada vez que inicie sesión exitosamente y renovar el identificador de sesión para prevenir fijación de sesión.
- **FR-005**: El sistema MUST aplicar autorización en el servidor en cada petición según los permisos de módulo asignados al rol vigente del usuario autenticado (consultando su estado y rol actualizado en cada petición), redirigiendo con aviso de acceso denegado si intenta acceder a un módulo no permitido.
- **FR-006**: El rol `Administrador` MUST tener acceso completo garantizado a todos los módulos del sistema (incluidos módulos de negocio existentes y los módulos administrativos `"Usuarios"` y `"Roles"`).
- **FR-007**: El sistema MUST adaptar dinámicamente el menú de navegación principal mostrando exclusivamente los módulos autorizados para el rol del usuario en sesión, además de mostrar el nombre del usuario, su rol y la opción `"Cerrar sesión"`.
- **FR-008**: Si durante una sesión activa la cuenta del usuario o su rol pasan a estado `Inactivo`, el sistema MUST invalidar la sesión en la siguiente petición y devolverlo a la pantalla de inicio de sesión con un aviso explicativo.
- **FR-009**: El sistema MUST permitir al `Administrador` listar, crear, editar y eliminar cuentas de usuario gestionando: nombre completo (obligatorio, máximo 100 caracteres), correo electrónico (obligatorio, formato válido, único sin distinguir mayúsculas, máximo 100 caracteres), contraseña (obligatoria al crear, opcional al editar, mínimo 8 y máximo 72 caracteres, acompañada de confirmación coincidente), rol asignado (obligatorio, perteneciente a roles activos al asignar) y estado (`Activo` o `Inactivo`).
- **FR-010**: Al editar un usuario, si los campos de nueva contraseña y confirmación se dejan vacíos, el sistema MUST conservar la contraseña actual; si se completa alguno de ellos, MUST exigir ambos válidos y coincidentes antes de actualizar la contraseña cifrada.
- **FR-011**: El sistema MUST impedir que un `Administrador` en sesión elimine o desactive su propia cuenta, y MUST impedir eliminar, desactivar o cambiar de rol al último usuario `Administrador` activo del sistema.
- **FR-012**: El sistema MUST permitir al `Administrador` listar, crear, editar y eliminar roles gestionando: nombre del rol (obligatorio, único sin distinguir mayúsculas, máximo 50 caracteres), descripción (opcional), lista de permisos por módulo (obligatoria al menos una selección del catálogo de módulos disponibles en la aplicación) y estado (`Activo` o `Inactivo`).
- **FR-013**: El sistema MUST impedir eliminar o desactivar el rol `Administrador`, y MUST impedir eliminar cualquier rol que tenga al menos un usuario asignado, mostrando un mensaje explicativo claro en ambos casos.
- **FR-014**: El sistema MUST validar autoritativamente en el servidor todos los formularios (login, usuarios y roles), permaneciendo en la vista ante errores, mostrando mensajes por campo y preservando los valores ingresados (excepto contraseñas).
- **FR-015**: El sistema MUST permitir filtrar el listado de usuarios por rol asignado, estado (`Activo` / `Inactivo`) y búsqueda parcial por nombre o correo (sin distinguir mayúsculas), con acción para limpiar filtros y estado vacío diferenciado.
- **FR-016**: El sistema MUST inicializar de forma reproducible al menos 3 roles predeterminados (`Administrador`, `Entrenador`, `Recepcionista`) con sus permisos asignados y al menos 3 usuarios iniciales de prueba (uno por rol) con contraseñas seguras y conocidas para demostración inmediata.
- **FR-017**: El sistema MUST validar la existencia del usuario o rol solicitado antes de mostrar edición o ejecutar actualización/eliminación, redirigiendo con aviso de registro no encontrado si no existe.
- **FR-018**: El sistema MUST requerir confirmación explícita antes de eliminar un usuario o rol permitido e informar el resultado de cada operación mediante alertas visibles de éxito o error.
- **FR-019**: El sistema MUST mostrar todos los datos ingresados por los usuarios estrictamente como texto seguro, evitando la interpretación de contenido no autorizado, y nunca almacenar ni mostrar contraseñas en texto plano.

### Key Entities

- **Rol**: Perfil de autorización que agrupa permisos de acceso a los módulos de la aplicación. Atributos clave: identificador único, nombre único, descripción, conjunto de módulos autorizados, estado (`Activo` o `Inactivo`) y fecha de creación. Se relaciona de uno a muchos (`1:N`) con Usuario del Sistema.
- **Usuario del Sistema**: Cuenta perteneciente a un miembro del personal del gimnasio para operar la aplicación. Atributos clave: identificador único, referencia obligatoria a Rol, nombre completo, correo electrónico único, credencial protegida (hash seguro), estado (`Activo` o `Inactivo`), fecha/hora de último acceso y fecha de creación.
- **Sesión de Acceso**: Estado autenticado temporal asociado a un Usuario del Sistema activo mientras navega entre pantallas tras validar sus credenciales, utilizado para verificar identidad, estado vigente y permisos en cada petición hasta cerrar sesión.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: El 100% de las peticiones no autenticadas hacia módulos operativos o administrativos son bloqueadas antes de mostrar información sensible y redirigidas al inicio de sesión.
- **SC-002**: El 100% de los intentos de acceso directo a módulos fuera de los permisos del rol autenticado son denegados en el servidor con notificación clara, manteniendo además el menú sincronizado con dichos permisos.
- **SC-003**: Un `Administrador` puede crear un rol personalizado, crear un usuario con ese rol e iniciar sesión verificando sus permisos restringidos en menos de 2 minutos.
- **SC-004**: El 100% de los intentos de dejar el sistema sin un `Administrador` activo (por auto-desactivación, auto-eliminación, desactivación/borrado del último administrador o desactivación del rol `Administrador`) y el 100% de los intentos de eliminar un rol con usuarios son bloqueados con aviso explicativo.
- **SC-005**: El 100% de las contraseñas almacenadas se guardan mediante cifrado irreversible seguro (0 contraseñas almacenadas o mostradas en texto plano) y el 100% de envíos con validaciones inválidas muestran errores por campo sin perder los datos no sensibles ingresados.
- **SC-006**: Al iniciar sesión o editar permisos de un rol, el cambio de visibilidad y autorización aplica de inmediato en la siguiente carga de página.

## Assumptions

- Las cuentas de usuario de este módulo representan al personal interno del gimnasio (`Administrador`, `Entrenador`, `Recepcionista`, etc.) que gestiona la plataforma; la gestión de socios/clientes del gimnasio continúa en la entidad existente `Miembro`.
- La recuperación de contraseña por correo electrónico (envío de enlaces por SMTP) queda fuera del alcance de esta versión; el `Administrador` puede restablecer la contraseña de cualquier cuenta desde la edición de usuarios.
- El catálogo de módulos controlables por permisos contempla los módulos disponibles en el repositorio actual (`Miembros`, `Clases`, `Pagos`, `Rutinas`, `Servicios` cuando esté integrado, `Usuarios` y `Roles`), permitiendo que el rol `Administrador` acceda automáticamente a cualquier módulo registrado y que los roles personalizados configuren sus módulos desde un catálogo centralizado y fácil de ampliar tras los merges en `main`.
- Al probar la rama `005-access-management` de forma aislada antes de hacer merge con `002-gym-services` o con ramas de otros colaboradores, la aplicación debe adaptar el menú de módulos disponibles sin fallar si alguno de los otros módulos aún no está presente en esta rama.
- Se asume una contraseña inicial de demostración documentada para los 3 usuarios semilla (por ejemplo, `Admin123!`, `Entrenador123!`, `Recepcion123!`) para facilitar la evaluación académica, recomendando su cambio en producción.
