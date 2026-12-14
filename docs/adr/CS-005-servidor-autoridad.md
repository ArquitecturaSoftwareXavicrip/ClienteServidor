# CS-005 – El servidor es la autoridad de la validación e integridad

**Estado:** Aceptado · **Catálogo:** ADR-03

## Decisión
- Todo dato del CLIENTE se valida en el SERVIDOR con funciones comunes (`toInt`, `isText`, `isDate`,
  `toMoney`, listas permitidas). La validación del navegador es solo ayuda.
- Los valores con autoridad los decide el SERVIDOR: el **monto de un pago** es el precio del tipo de membresía
  en la base; los precios de servicios y productos salen del catálogo; los permisos, del rol.
- La base refuerza las reglas con `CHECK`, `FOREIGN KEY`, `UNIQUE`, índices parciales y `EXCLUDE`.
- El CLIENTE nunca recibe detalles internos (SQL, host, usuario): ve un mensaje genérico con el código de
  seguimiento; el detalle va al log del SERVIDOR.

## Cumplimiento en el código
- `controllers/*Controller.php`: métodos estáticos `validate*`/`read*`, probados en `tests/`.
- `models/Payment.php::create()`: `INSERT ... SELECT t.price FROM membership_types`.
- `config/database.php` y `public/index.php`: `AppLog::fail()` sin `getMessage()` hacia el CLIENTE.
- `database/schema.sql`.
