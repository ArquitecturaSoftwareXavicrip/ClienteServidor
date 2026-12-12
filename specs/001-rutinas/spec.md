# Feature Specification: Rutinas y seguimiento del entrenamiento

**Feature Branch**: `feature/modulo-rutinas`

**Created**: 2026-12-12

**Status**: Draft

**Input**: "Grupo 3: módulo gestionar rutinas de ejercicios, sin romper el estilo arquitectónico
Cliente-Servidor. Un CRUD es muy simple."

## Contexto

El gimnasio administra miembros, clases y pagos, pero no sabe qué entrena cada miembro ni si
cumple su plan. La rama ya tiene una **base**, escrita antes de este spec: crear, editar y
eliminar rutinas y ejercicios escritos a mano. Este spec describe su evolución a cuatro
capacidades: catálogo, plan semanal, asignación y registro de entrenamientos.

## Actores

- **Instructor**: mantiene el catálogo, arma rutinas y las asigna.
- **Miembro**: consulta su semana y registra lo que entrenó.

La aplicación no tiene inicio de sesión: ambos usan las mismas pantallas y el miembro se elige de
una lista. Los roles describen quién hace la tarea, no un control de acceso.

## Historias de usuario

### US1 - Catálogo visual de ejercicios (P1)

El catálogo llega precargado desde la librería
[free-exercise-db](https://github.com/yuhonas/free-exercise-db) (880 ejercicios, Unlicense; 873 con dos fotos y 7 sin foto).
El instructor busca por nombre y filtra por músculo y equipo, ve la foto de cada resultado y abre
la ficha con sus dos fotos (posición inicial y final) y los pasos antes de usarlo. También puede agregar propios.

**Prueba independiente**: buscar un ejercicio, leer su ficha y agregarlo a una rutina.

1. **Given** el catálogo cargado, **When** se filtra por músculo "pecho" y equipo "mancuerna",
   **Then** solo aparecen ejercicios que cumplen ambos, paginados.
2. **Given** un ejercicio de la librería, **When** se abre su ficha, **Then** se ven músculo
   objetivo, equipo, las fotos y los pasos.
3. **Given** existe un ejercicio, **When** se crea otro con el mismo nombre sin importar
   mayúsculas, **Then** se rechaza por duplicado.
4. **Given** un ejercicio usado en una rutina o en un registro, **When** se intenta eliminar,
   **Then** se rechaza y se explica por qué.
5. **Given** una foto que no carga o un ejercicio propio sin foto, **When** se muestra,
   **Then** aparece su nombre en texto alternativo y la pantalla sigue funcionando.
6. **Given** el catálogo ya importado, **When** se vuelve a ejecutar la carga, **Then** no se
   duplica nada.

### US2 - Plan semanal (P1)

El instructor arma la rutina eligiendo ejercicios del catálogo para cada día, con orden, series,
repeticiones y descanso, y ve o imprime la semana completa.

**Prueba independiente**: armar una rutina de lunes y jueves y abrir su vista semanal.

1. **Given** una rutina, **When** se agrega un ejercicio al lunes, **Then** queda al final del
   lunes.
2. **Given** dos ejercicios el lunes, **When** se sube el segundo, **Then** intercambian el orden.
3. **Given** el lunes ya tiene "Sentadilla", **When** se agrega otra vez el lunes, **Then** se
   rechaza.
4. **Given** una rutina con ejercicios, **When** se imprime la semana, **Then** salen los días con
   sus ejercicios, sin menú ni botones.

### US3 - Asignación a miembros (P1)

El instructor asigna una rutina (plantilla) a uno o varios miembros con fecha de inicio y fin.

**Prueba independiente**: asignar la misma rutina a dos miembros y verla en cada uno.

1. **Given** un miembro activo, **When** se le asigna una rutina del 1 al 31 de enero, **Then**
   esa es su rutina en esas fechas.
2. **Given** esa asignación, **When** se intenta otra que se cruza en fechas, **Then** se rechaza.
3. **Given** un miembro inactivo o suspendido, **When** se le asigna una rutina, **Then** se
   rechaza.
4. **Given** una fecha de fin anterior al inicio, **When** se guarda, **Then** se rechaza.
5. **Given** una rutina sin ejercicios, **When** se intenta asignar, **Then** se rechaza.

### US4 - Registro y progreso (P2)

El miembro registra, por fecha, las series, repeticiones y peso que hizo, y consulta su
historial, sus récords y su cumplimiento.

**Prueba independiente**: registrar dos entrenamientos y comprobar historial, récord y
porcentaje.

1. **Given** una asignación vigente, **When** el miembro registra la fecha de hoy, **Then** el
   formulario propone los ejercicios planificados para ese día de la semana.
2. **Given** ya existe un registro de esa fecha, **When** se registra otra vez, **Then** se
   rechaza.
3. **Given** una fecha futura o fuera de la asignación, **When** se registra, **Then** se rechaza.
4. **Given** sentadilla con 60 kg y luego 70 kg, **When** se consulta el progreso, **Then** el
   récord es 70 kg con su fecha.
5. **Given** un plan de lunes y jueves con 4 fechas planificadas transcurridas y 3 registradas,
   **When** se consulta, **Then** el cumplimiento es 75 %.

## Requisitos funcionales

- **FR-001**: El nombre de un ejercicio es único sin distinguir mayúsculas.
- **FR-002**: Los músculos y el equipo son los de la librería, mostrados en español.
- **FR-003**: Series de 1 a 20, repeticiones de 1 a 200, descanso de 0 a 600 s, peso de 0 a
  500 kg (0 es peso corporal).
- **FR-004**: Un miembro no puede tener asignaciones con fechas cruzadas (extremos incluidos).
- **FR-005**: El cumplimiento es fechas planificadas con registro dividido para fechas
  planificadas desde el inicio hasta hoy o el fin, lo que ocurra primero. Entrenar un día no
  planificado se guarda en el historial, pero no suma. Sin fechas transcurridas se muestra "—".
- **FR-006**: Cambiar una rutina no altera los registros ya guardados.
- **FR-007**: Una rutina con asignaciones no se puede eliminar.
- **FR-008**: Un registro equivocado se puede eliminar y volver a ingresar.
- **FR-009**: Las rutinas ya creadas por la base conservan sus ejercicios al actualizar el
  esquema (quedan en lunes y enlazados al catálogo).
- **FR-010**: La carga toma datos de la librería. Los nombres y las instrucciones vienen en
  inglés y se muestran así.
- **FR-011**: Las fotos no se copian al repositorio: el CLIENTE las pide a la URL pública de la
  librería, fijada a una versión concreta. Se necesita internet para verlas.
## Requisitos no funcionales

- **NFR-001 Cliente-Servidor**: toda regla se valida en el SERVIDOR; el CLIENTE solo presenta y
  envía peticiones HTTP, y nunca accede a la base de datos.
- **NFR-002 Estructura**: se mantiene MVC (modelos, controladores, vistas) y PHP sin framework ni
  dependencias nuevas de producción.
- **NFR-003 Seguridad**: consultas preparadas, salidas escapadas, cambios solo por POST con token
  CSRF, y ningún secreto en el código.
- **NFR-004 Pipeline**: el módulo no agrega hallazgos reales al pipeline DevSecOps; los falsos
  positivos se documentan.
- **NFR-005 Pruebas**: cada regla de FR-001 a FR-009 y FR-011 tiene al menos una prueba automática.

## Entidades

- **Ejercicio**: nombre, músculo principal, equipo, instrucciones, fotos.
- **Rutina**: nombre, objetivo, nivel.
- **Ejercicio planificado**: rutina, ejercicio, día, orden, series, repeticiones, descanso.
- **Asignación**: rutina, miembro, inicio, fin.
- **Entrenamiento**: asignación, fecha.
- **Serie realizada**: entrenamiento, ejercicio, series, repeticiones, peso.

## Criterios de éxito

- **SC-001**: Un instructor arma una rutina de 3 días y la asigna en menos de 5 minutos.
- **SC-002**: Un miembro registra su entrenamiento del día en menos de 2 minutos.
- **SC-003**: Las cuatro historias se demuestran en los dos nodos en menos de 3 minutos de video.
- **SC-004**: Todas las pruebas pasan en el pipeline.

## Fuera de alcance

Inicio de sesión y roles, gráficas, notificaciones, y cambios en
los módulos de otros grupos.

## Supuestos por confirmar

- Cada serie realizada se resume por ejercicio (series, repeticiones y peso usado), no serie por
  serie.
- El progreso es P2: si falta tiempo, se entrega US1 a US3.
