# Guía de Validación Rápida (Quickstart): Gestión de Servicios del Gimnasio

**Feature**: `002-gym-services` | **Fecha**: 2026-12-14 | **Referencias**: [data-model.md](data-model.md), [contracts/http-routes.md](contracts/http-routes.md)

Esta guía verifica de extremo a extremo el **Módulo de Servicios del Gimnasio** sobre la rama `002-gym-services` y el despliegue Docker en 2 nodos.

---

## 1. Prerrequisitos y Arranque (2 Nodos Docker)

```bash
docker compose up -d --build
```

Aplicar/re-ejecutar `database/schema.sql` dos veces consecutivas sobre `gimnasio-db` para validar creación idempotente y siembra sin duplicados ([data-model.md](data-model.md)):

```bash
docker compose exec -T db psql -U postgres -d gimnasio_db -f /docker-entrypoint-initdb.d/01-schema.sql
docker compose exec -T db psql -U postgres -d gimnasio_db -f /docker-entrypoint-initdb.d/01-schema.sql
docker compose exec -T db psql -U postgres -d gimnasio_db -c "SELECT (SELECT COUNT(*) FROM services) AS services_count, (SELECT COUNT(*) FROM service_requests) AS requests_count;"
```

**Resultado esperado**: `services_count = 4`, `requests_count = 2` sin errores en ambas ejecuciones.

---

## 2. Escenarios de Validación End-to-End (`http://localhost:8082`)

### Escenario A — Catálogo, Alta y Validaciones (US1)
1. Abrir `http://localhost:8082/index.php` y hacer clic en **"Servicios"** (`/index.php?controller=service&action=index`).
2. Confirmar los 4 servicios semilla con su categoría, precio, duración, especialista, contrataciones y estado (`Disponible`/`No disponible`).
3. Crear un nuevo servicio válido en **"➕ Nuevo Servicio"** y verificar redirección con alerta de éxito.
4. Intentar crear un servicio con nombre duplicado (p. ej. `"evaluación física inicial"` en minúsculas) o precio `-10` / duración `2`.
5. **Esperado**: Rechaza el envío, muestra error por campo y conserva los valores ingresados.

### Escenario B — Edición y Protección de Borrado (US2)
1. Editar un servicio existente cambiando su precio y guardando; confirmar cambio en el catálogo.
2. Intentar eliminar **"Evaluación Física Inicial"** (que posee 1 contratación).
3. **Esperado (`SC-004`)**: Bloquea la eliminación mostrando aviso `"No se puede eliminar un servicio con contrataciones registradas. Cámbielo a No disponible."`.
4. Eliminar un servicio sin contrataciones (p. ej. **"Asesoría Nutricional Deportiva"** o el creado en A) confirmando el diálogo; verificar que desaparece.

### Escenario C — Contrataciones en Detalle y Bloqueo si `No disponible` (US3)
1. Entrar a **"Ver Contrataciones"** de **"Sesión de Entrenamiento Personal"** (`Disponible`).
2. Hacer clic en **"➕ Registrar Contratación"**, verificar que el monto viene pre-sugerido con el precio actual del servicio, seleccionar un miembro, fecha, estado `Confirmada` y guardar.
3. Editar el estado de esa contratación a `Completada` y luego eliminar una contratación individual confirmando el diálogo.
4. Abrir **"Masaje de Descarga Muscular"** (`No disponible`) e intentar acceder a `action=createRequest&service_id=...`.
5. **Esperado (`SC-005`)**: Redirige al detalle con aviso `"El servicio seleccionado no está disponible para nuevas contrataciones."`.

### Escenario D — Filtros, Cascada de Miembro y Seguridad (US4 y Edge Cases)
1. En `/index.php?controller=service&action=index`, filtrar por categoría, estado y texto parcial (ej. `"Sofía"` o `"masaje"`), probar combinación vacía y pulsar **"Limpiar filtros"**.
2. Crear un miembro temporal, registrarle una contratación y eliminar ese miembro desde **"Miembros"**: comprobar que su contratación se elimina automáticamente (`ON DELETE CASCADE`).
3. Probar IDs inexistentes (`show&id=999999`, `editRequest&id=999999`) -> redirige con `"Registro no encontrado"`.
4. Ingresar `<script>alert(1)</script>` en notas/descripción y confirmar que se muestra como texto plano.

---

## 3. Puertas de Calidad y DevSecOps

```bash
# Sintaxis PHP dentro del contenedor servidor
docker compose exec -T servidor sh -c 'find /var/www/html -name "*.php" -not -path "*/vendor/*" -exec php -l {} \;'

# Reglas de seguridad del pipeline
grep -rn -e "->query(" --include="*.php" models/Service*.php controllers/ServiceController.php
grep -rn -e "echo.*\$" --include="*.php" views/services/ | grep -v "htmlspecialchars"
grep -rn -E -e "eval\(|exec\(|system\(|shell_exec\(|passthru\(" --include="*.php" models/Service*.php controllers/ServiceController.php views/services/
```

**Resultado esperado**: 0 errores de sintaxis y 0 hallazgos en los tres chequeos grep.
