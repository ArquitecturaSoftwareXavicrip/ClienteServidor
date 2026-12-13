# Módulo: Gestión de Rutinas de Ejercicios (`001-exercise-routines`)

Documentación técnica y de proceso del módulo **"Gestión de Rutinas de Ejercicios"**, implementado en la aplicación web PHP de gestión de gimnasio respetando estrictamente la arquitectura **Cliente-Servidor**, el patrón **MVC** puro, las reglas **DevSecOps** del proyecto y la metodología **Spec-Driven Development (SDD)** con **GitHub Spec Kit**.

---

## 1. Descripción General y Objetivo

El módulo permite administrar planes de entrenamiento (rutinas generales o personalizadas para miembros registrados) y los ejercicios específicos que componen cada rutina (orden, grupo muscular, series, repeticiones o duración, descanso en segundos y notas técnicas), integrándose de forma nativa con el módulo existente de **Miembros** (`members`).

Principios arquitectónicos preservados:
- **Separación Cliente-Servidor**: Toda lógica de negocio, validación autoritativa, enrutamiento y acceso a datos reside en el **SERVIDOR** (PHP + PostgreSQL); el **CLIENTE** (navegador web) se limita a presentar HTML sanitizado, capturar formularios y aplicar estilos responsivos y confirmaciones UX.
- **Patrón MVC Puro**: Sin frameworks externos; modelos PDO independientes, controlador único cohesionado y vistas desacopladas reutilizando `header.php`, `footer.php` y `style.css`.

---

## 2. Proceso de Desarrollo Guiado por Especificaciones (SDD con Spec Kit)

El módulo se construyó siguiendo el flujo completo de **Spec Kit** (`1.4.5.dev0` integrado con `agy`):

| Fase | Comando / Paso | Propósito y Resultado | Artefacto Principal |
|------|----------------|-----------------------|---------------------|
| 1. Inicialización | `specify init --here --integration agy` | Instalación de infraestructura SDD y skills en el proyecto | [.specify/](.specify/) y [.agents/](.agents/) |
| 2. Constitución | `/speckit-constitution` | Ratificación de 5 principios no negociables (Cliente-Servidor, MVC, Seguridad DevSecOps, PostgreSQL idempotente, Calidad CI/CD) (`v1.0.0`) | [constitution.md](.specify/memory/constitution.md) |
| 3. Especificación | `/speckit-specify` | Definición agnóstica a tecnología: 4 Historias de Usuario (`P1`–`P4`), 6 Casos Límite, 16 Requisitos Funcionales (`FR-001`–`FR-016`), 6 Criterios de Éxito (`SC-001`–`SC-006`) y checklist `16/16` | [spec.md](specs/001-exercise-routines/spec.md) y [requirements.md](specs/001-exercise-routines/checklists/requirements.md) |
| 4. Planificación | `/speckit-plan` | Investigación de decisiones (`research.md`), modelo ER/validaciones (`data-model.md`), contrato de 12 rutas HTTP (`http-routes.md`), guía E2E (`quickstart.md`) y `Constitution Check` (`5/5 PASS`) | [plan.md](specs/001-exercise-routines/plan.md) |
| 5. Tareas | `/speckit-tasks` | Desglose en **25 tareas** (`T001`–`T025`) ordenadas en 7 fases con citación explícita de los 20 campos restringidos del modelo de datos | [tasks.md](specs/001-exercise-routines/tasks.md) |
| 6. Análisis Cruzado | `/speckit-analyze` | Verificación de consistencia entre constitución, spec, plan, modelo, contratos y tareas: **100% cobertura**, **0 críticos**, **5 refinamientos** aplicados antes de codificar | — |
| 7. Implementación | `/speckit-implement` | Ejecución completa de las **25/25 tareas (`[X]`)**, auditoría estática DevSecOps y puesta en marcha con Docker | Código fuente y `tasks.md` (`25/25 [X]`) |

---

## 3. Arquitectura Cliente-Servidor y Estructura MVC

### Flujo de Comunicación

```text
1. CLIENTE (Navegador - views/routines/*.php)
   ↓ Envía petición HTTP GET/POST (?controller=routine&action=...)

2. SERVIDOR (public/index.php - Router Frontal)
   ↓ Resuelve 'routine' => RoutineController y ejecuta la acción

3. CONTROLADOR (controllers/RoutineController.php)
   ↓ Valida método HTTP, IDs y reglas de negocio (validateRoutine / validateExercise)

4. MODELOS (models/Routine.php, models/RoutineExercise.php, models/Member.php)
   ↓ Ejecutan consultas SQL mediante prepared statements PDO

5. BASE DE DATOS (PostgreSQL - routines, routine_exercises, members)
   ↓ Garantiza CHECKs, ON DELETE SET NULL y ON DELETE CASCADE

6. CONTROLADOR → PRG (Redirect 302 con ?success=...|?error=...) o Vista HTML
   ↓ Sanitiza salidas con htmlspecialchars()

7. CLIENTE (Navegador)
   ↓ Renderiza tabla, detalle, filtros o errores de validación preservando entradas
```

### Inventario de Archivos del Módulo

#### SERVIDOR (PHP y PostgreSQL)
- `database/schema.sql` *(modificado)*: Tablas `routines` y `routine_exercises`, índices y datos semilla idempotentes.
- `config/database.php` *(modificado)*: Lectura opcional de variables de entorno (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`) con respaldo en constantes locales.
- `models/Routine.php` *(creado)*: Constantes de catálogos (`GOALS`, `DIFFICULTIES`, `STATUSES`) y métodos PDO `getAll()`, `getById()`, `create()`, `update()`, `delete()`.
- `models/RoutineExercise.php` *(creado)*: Constante `MUSCLE_GROUPS` y métodos PDO `getByRoutineId()`, `getById()`, `getNextOrder()`, `create()`, `update()`, `delete()`.
- `controllers/RoutineController.php` *(creado)*: 12 acciones CRUD, detalle, ejercicios y filtros con validación autoritativa en servidor.
- `public/index.php` *(modificado)*: Registro de `'routine' => 'RoutineController'` en `$controllers`.

#### CLIENTE (HTML, CSS y UX)
- `views/layouts/header.php` *(modificado)*: Enlace `"Rutinas"` en la barra de navegación principal.
- `public/assets/css/style.css` *(modificado)*: Estilos responsivos acotados (`.filter-form`, `.filter-grid`, `.filter-actions`, `.routine-summary`, `.detail-grid`, `.detail-item`, `.actions-inline`, `.badge-info`, `.empty-state`).
- `views/routines/index.php` *(creado)*: Listado de rutinas, filtros `GET` combinables y acciones por fila.
- `views/routines/create.php` *(creado)*: Formulario de creación de rutina.
- `views/routines/edit.php` *(creado)*: Formulario de edición de rutina (incluye estado y asignación/desasignación de miembro).
- `views/routines/show.php` *(creado)*: Ficha detallada de la rutina y tabla ordenada de sus ejercicios.
- `views/routines/exercise_create.php` *(creado)*: Formulario para agregar un ejercicio a una rutina.
- `views/routines/exercise_edit.php` *(creado)*: Formulario para editar un ejercicio existente.

#### Contenedores y Documentación
- `Dockerfile`, `docker-compose.yml`, `docker/nginx-cliente.conf`, `.dockerignore` *(creados)*: Entorno distribuido en 2 nodos (`Nodo 1 Cliente Nginx` en `10.28.0.10`, `Nodo 2 Servidor PHP` en `10.28.0.20` + `PostgreSQL 14` en `10.28.0.21`).
- `Modulo_Rutinas_Ejercicios.md` *(creado)*: Este documento resumen.
- `.specify/`, `.agents/` y `specs/001-exercise-routines/` *(creados)*: Artefactos de Spec Kit y especificación completa.

---

## 4. Diseño de Base de Datos (PostgreSQL)

Se agregaron dos tablas relacionales en [database/schema.sql](database/schema.sql):

1. **`routines`**:
   - Campos: `id`, `member_id` (opcional, `NULL` = `"General"`), `name`, `goal`, `difficulty`, `duration_minutes` (`1..300`), `frequency`, `description`, `status` (`'active'` | `'inactive'`), `created_at`.
   - Integridad referencial: `member_id REFERENCES members(id) ON DELETE SET NULL`. Si se elimina un miembro del gimnasio, sus rutinas **no se pierden** y pasan automáticamente a asignación `"General"`.
   - Índices: `idx_routines_member_id` y `idx_routines_difficulty_status`.
2. **`routine_exercises`**:
   - Campos: `id`, `routine_id`, `name`, `muscle_group`, `sets` (`1..50`), `reps`, `rest_seconds` (`0..600` o `NULL`), `exercise_order` (`>= 1`), `notes`, `created_at`.
   - Integridad referencial: `routine_id REFERENCES routines(id) ON DELETE CASCADE`. Al eliminar una rutina, todos sus ejercicios asociados se eliminan automáticamente sin dejar registros huérfanos.
   - Índice: `idx_routine_exercises_routine_id` sobre `(routine_id, exercise_order)`.
3. **Semilla idempotente (`INSERT ... SELECT ... WHERE NOT EXISTS`)**:
   - Precarga **3 rutinas** representativas (*Fuerza Base Cuerpo Completo*, *Hipertrofia Tren Superior* asociada a `juan.perez@email.com` y *Acondicionamiento Metabólico*) junto con **9 ejercicios** (3 por rutina), segura ante múltiples ejecuciones consecutivas de `schema.sql`.

---

## 5. Rutas HTTP y Funcionalidades Implementadas

Todas las rutas ingresan por `/index.php?controller=routine&action=<accion>`:

| Acción (`action`) | Método | Descripción |
|-------------------|--------|-------------|
| `index` | `GET` | Lista rutinas con conteo de ejercicios, filtros combinables (`difficulty`, `status`, `member_id` incluyendo `'general'`) y estado vacío diferenciado |
| `create` | `GET` | Muestra formulario de nueva rutina |
| `store` | `POST` | Valida en servidor, guarda nueva rutina y redirige PRG con `success=created` (o re-renderiza preservando entradas si hay errores) |
| `show` | `GET` | Muestra ficha resumen de una rutina y sus ejercicios ordenados por `exercise_order ASC, id ASC` |
| `edit` | `GET` | Carga formulario de edición de una rutina existente |
| `update` | `POST` | Valida y actualiza rutina (incluyendo estado `Activa`/`Inactiva` y miembro/`General`), preservando entradas ante errores |
| `delete` | `GET` | Elimina rutina existente (y ejercicios en cascada) previa confirmación en cliente |
| `createExercise` | `GET` | Formulario para agregar ejercicio a una rutina con `exercise_order` sugerido |
| `storeExercise` | `POST` | Valida y registra el ejercicio en la rutina padre con redirección PRG a `show` |
| `editExercise` | `GET` | Carga formulario de edición de un ejercicio individual |
| `updateExercise` | `POST` | Valida y actualiza el ejercicio preservando entradas ante error |
| `deleteExercise` | `GET` | Elimina un ejercicio individual previa confirmación sin afectar la rutina ni otros ejercicios |

---

## 6. Ejecución Local en Dos Nodos con Docker (`DESPLIEGUE_DOS_NODOS.md`)

El proyecto puede levantarse completo simulando la arquitectura distribuida en dos nodos sobre una red Docker dedicada (`10.28.0.0/24`) con un solo comando:

| Nodo | Contenedor | Rol | IP Interna | Puerto Host |
|------|------------|-----|------------|-------------|
| **Nodo 1 (Cliente)** | `gimnasio-cliente` (`nginx:alpine`) | Sirve assets estáticos (`/assets/`) y envía peticiones HTTP al Servidor | `10.28.0.10` | `8082` |
| **Nodo 2 (Servidor)** | `gimnasio-servidor` (`PHP 8.1`) | Ejecuta router, controladores, modelos y genera HTML | `10.28.0.20` | `8000` |
| **BD (Nodo 2)** | `gimnasio-db` (`postgres:14`) | Persistencia relacional con `schema.sql` precargado | `10.28.0.21` | `5432` |

```bash
# Construir e iniciar los contenedores en segundo plano
docker compose up -d --build

# Verificar estado e IPs asignadas de ambos nodos
docker compose ps
docker inspect -f '{{.Name}} -> {{range .NetworkSettings.Networks}}{{.IPAddress}}{{end}}' gimnasio-cliente gimnasio-servidor gimnasio-db

# Ver logs en tiempo real del Nodo Servidor (muestra peticiones desde 10.28.0.10)
docker compose logs -f servidor

# Detener los contenedores (conserva los datos en el volumen pgdata)
docker compose down

# Reiniciar base de datos desde cero
docker compose down -v && docker compose up -d --build
```

URLs locales disponibles accediendo a través del **Nodo 1 (Cliente)**:
- **Aplicación principal**: `http://localhost:8082/index.php`
- **Módulo de Rutinas**: `http://localhost:8082/index.php?controller=routine&action=index`

---

## 7. Verificación, Seguridad y Calidad (DevSecOps)

Validaciones ejecutadas y comprobadas sobre la implementación final:

- **Sintaxis PHP (`php -l`)**: Ejecutada dentro del contenedor `gimnasio-app` sobre los **28 archivos `.php`** del repositorio con **0 errores de sintaxis**.
- **Base de datos PostgreSQL 14**: Re-ejecución idempotente de `database/schema.sql` dentro de `gimnasio-db` sin errores ni duplicación (`routines = 3`, `routine_exercises = 9`, `members = 3`).
- **Pruebas HTTP (`localhost:8000`)**:
  - Listado de rutinas (`action=index`): **HTTP 200**, renderizando las 3 rutinas semilla y sin errores PHP.
  - Detalle de rutina (`action=show&id=1`): **HTTP 200**, mostrando los 3 ejercicios ordenados.
  - Filtro combinable (`action=index&difficulty=Intermedio&status=active`): **HTTP 200**, filtrando exactamente la rutina coincidente.
  - Módulo existente de miembros (`controller=member&action=index`): **HTTP 200**, sin regresiones.
- **Seguridad y Estándares DevSecOps**:
  - **0** llamadas `->query()` en `Routine.php`, `RoutineExercise.php` y `RoutineController.php` (100% *prepared statements* `prepare()` + `execute()`).
  - **0** salidas sin `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` en `views/routines/*.php`.
  - **0** funciones peligrosas (`eval`, `exec`, `system`, `shell_exec`, `passthru`).
  - **0** observaciones de formato (indentación, líneas <= 120 caracteres en modelos/controlador, sin espacios finales, etiquetas `?>` omitidas en clases PHP y comentarios explícitos `CLIENTE`/`SERVIDOR`).

Para una guía detallada de pruebas manuales adicionales (validaciones de rangos límite, eliminación de miembro con `ON DELETE SET NULL`, eliminación en cascada y prueba XSS), consulta [specs/001-exercise-routines/quickstart.md](specs/001-exercise-routines/quickstart.md).
