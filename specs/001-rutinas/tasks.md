# Tareas: Rutinas y seguimiento

Cada tarea: primero la prueba, luego el código, y un commit.

## Base
- [x] T001 Pruebas contra PostgreSQL: `tests/DatabaseTestCase.php` (esquema limpio por prueba) y
      servicio en el job `unit-tests`.
- [x] T002 `SecureController` con sesión, CSRF y validación; `RoutineController` lo usa.
- [x] T003 Esquema por historia en `database/schema.sql`, idempotente y probado ejecutándolo dos veces.

## US1 - Catálogo (P1)
- [x] T004 Datos, generador, `exercises_seed.sql`, montaje en `docker-compose.yml` y prueba de carga
      repetible (FR-010, FR-002).
- [x] T005 Modelo: búsqueda paginada por nombre, músculo y equipo (US1.1).
- [x] T006 Controlador y vistas: lista con fotos, ficha, alta y baja (FR-001, FR-011, US1.2-5).

## US2 - Plan semanal (P1)
- [x] T007 Modelo: agregar por día, ordenar y quitar (FR-003, US2.1-3).
- [x] T008 Vista semanal con selector de ejercicio e impresión (US2.4).

## US3 - Asignación (P1)
- [x] T009 Modelo y restricciones: cruces, miembro activo, rutina vacía, borrado (FR-004, FR-007).
- [x] T010 Controlador y vistas para asignar a varios miembros (US3).

## US4 - Registro y progreso (P2)
- [x] T011 Función de cumplimiento con sus pruebas (FR-005).
- [x] T012 Modelo de registro: fecha válida, una vez por día, eliminar (FR-006, FR-008).
- [x] T013 Formulario del día, historial y récords (US4).

## Cierre
- [x] T014 Menú, `docker/README.md` con la carga del catálogo y guion del video.
- [ ] T015 Recorrido completo en los dos nodos y ejecución del pipeline.

**Orden**: T001 a T003 bloquean todo. US1 antes de US2, US2 antes de US3, US3 antes de US4.
**Recorte posible**: si falta tiempo, omitir T011 a T013.
