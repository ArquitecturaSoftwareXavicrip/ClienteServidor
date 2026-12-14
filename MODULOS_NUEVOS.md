# Módulos nuevos: Servicios, Casilleros, Alimentación, Accesos y Productos

Primera versión (2026-12-14). Siguen el mismo estilo MVC del módulo de Rutinas:
controlador que hereda de `SecureController` (sesión, token CSRF, cambios solo por POST,
validación de entradas), modelo con consultas preparadas y vistas que solo muestran HTML.

## Cómo respetan la arquitectura Cliente-Servidor

```
Navegador (CLIENTE) -> Nginx 172.30.0.20 -> PHP 172.30.0.10 (SERVIDOR) -> PostgreSQL (red interna)
```

- El CLIENTE solo envía formularios y muestra el HTML que recibe; no hay lógica de negocio en JavaScript.
- Las reglas se deciden en el SERVIDOR: en PHP (validación) y en la base (restricciones).
  Ejemplos: el stock nunca baja de cero, un casillero tiene un solo alquiler activo,
  los permisos de cada rol se revisan en el router antes de ejecutar cualquier controlador.
- **Servidor sin estado (CS-004):** no se usa `session_start()`. Al iniciar sesión el SERVIDOR entrega
  un token firmado (HMAC-SHA256) en la cookie `auth` (HttpOnly, SameSite=Strict, 8 horas). El CSRF es
  un token *double-submit* firmado (cookie `csrf` + campo oculto). Cualquier réplica del nodo SERVIDOR
  puede atender cualquier petición, porque nada queda guardado en sus archivos.
- No cambia nada del despliegue en dos nodos: las tablas nuevas están en `database/schema.sql`,
  que Docker y los scripts ya cargan; el `Dockerfile` copia `models/`, `controllers/` y `views/` completos.

## Módulos

| Módulo | Ruta | Qué hace | Tablas |
|---|---|---|---|
| Servicios | `controller=service` | Catálogo de servicios (entrenador personal, nutricionista, sauna...) y contratos de miembros por fechas | `services`, `member_services` |
| Casilleros | `controller=locker` | Registro de casilleros (zona, tamaño, precio, mantenimiento), alquiler, liberación e historial | `lockers`, `locker_rentals` |
| Alimentación | `controller=diet` | Dietas con plan semanal (7 días × 5 comidas), calorías por día frente a la meta, copiar un día, asignar a miembros | `diets`, `diet_meals`, `diet_assignments` |
| Accesos | `controller=auth`, `controller=user` | Inicio y cierre de sesión, cambio de contraseña, usuarios con rol (Administrador, Recepción, Entrenador), activar o desactivar usuarios y bitácora de inicios de sesión | `users`, `access_logs` |
| Productos | `controller=product` | Inventario por categoría con alerta de stock bajo, reposición, ventas y total del día | `products`, `product_sales` |
| Rutinas y ejercicios | `controller=routine`, `exercise` | Ya existía (Grupo 3); no se cambió | — |

## Reglas garantizadas por la base de datos

- `member_services`: un miembro no puede tener el mismo servicio en fechas cruzadas (`EXCLUDE` con `btree_gist`).
- `locker_rentals`: índices únicos parciales: un alquiler activo por casillero y uno por miembro.
- `diet_assignments`: un miembro no puede tener dos dietas en fechas cruzadas. `diet_meals`: una comida de cada tipo por día.
- `users`: nombre de usuario único sin distinguir mayúsculas; contraseñas solo como hash (`password_hash`);
  `token_version` permite invalidar los tokens al cerrar sesión o cambiar la contraseña.
- Nunca queda el sistema sin un administrador activo (se comprueba dentro de una transacción).
- `products`: `stock >= 0`. La venta descuenta el stock y registra la venta en una sola transacción, con el precio del catálogo.

## Supuestos de esta primera versión (a confirmar)

1. **Accesos** = usuarios y roles del sistema (confirmado por Carlos). Permisos por rol:
   Administrador: todo. Recepción: Miembros, Clases, Pagos, Servicios, Casilleros, Productos.
   Entrenador: Rutinas, Ejercicios, Entrenamientos, Alimentación. Se cambian en `config/Permissions.php`.
2. **Servicios** se cobran con el precio del catálogo al contratar; no se registra el pago en `payments`.
3. **Casilleros**: el precio es mensual e informativo; al liberar se guarda la fecha en el historial.
4. **Productos**: la venta puede ser a un miembro o a un cliente sin membresía. El stock solo cambia con ventas y reposiciones.
5. **Alimentación**: comidas fijas (desayuno, media mañana, almuerzo, merienda, cena); las calorías son opcionales.

## Accesos: cómo entrar la primera vez

- Usuario inicial: **admin** / **Admin2026!**. El sistema obliga a cambiar la contraseña en el primer ingreso.
- Los usuarios nuevos reciben una contraseña temporal y también deben cambiarla al entrar.
- Tras 5 intentos fallidos en 15 minutos, el usuario queda bloqueado esos 15 minutos.
- Clave de firma: variable de entorno `APP_KEY` (32 caracteres o más) en el nodo SERVIDOR. Si no se define,
  el SERVIDOR genera una y la guarda en la base (tabla `app_keys`), compartida por todas las réplicas.
- Para que la bitácora muestre la IP real del equipo CLIENTE, Nginx debe enviar
  `proxy_set_header X-Real-IP $remote_addr;`.
- Los errores del router responden con su código HTTP (404 controlador o acción inexistente, 403 sin permiso, 500 error).

## Actualizar una base que ya existe

`schema.sql` se puede volver a ejecutar: solo crea lo que falta.

```bash
psql -d gimnasio_db -f database/schema.sql
# o en Docker (recrea todo):
docker compose -f docker/docker-compose.yml down -v && docker compose -f docker/docker-compose.yml up -d --build
```

## Pruebas

- `tests/NewModulesValidationTest.php`: validaciones del SERVIDOR, permisos por rol, política de contraseñas y tokens firmados (sin base).
- `tests/NewModulesDatabaseTest.php`: reglas de la base (requiere `DB_NAME` terminado en `_test`).

```bash
DB_NAME=gimnasio_test vendor/bin/phpunit
```
