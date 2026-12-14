# Módulo 6 — Gestión de Productos del Gimnasio

> **Estado**: Especificación preliminar (Fase 2). No implementado en código ni en base de datos. Respeta la [Arquitectura Objetivo](../arquitectura/arquitectura-objetivo.md) (PHP + MVC + SSR + PostgreSQL).

---

## 1. Objetivo

Administrar el catálogo de productos del gimnasio (suplementos, bebidas, indumentaria, accesorios), controlar sus existencias e historial de movimientos de inventario y registrar ventas con descuento transaccional de stock que impida vender cantidades superiores al inventario disponible.

---

## 2. Alcance funcional

- **Catálogo e inventario (`products`)**:
  - Registrar productos con SKU único, nombre, categoría, descripción, precio, stock inicial y stock mínimo de alerta.
  - Consultar productos e inventario filtrando por categoría, estado (`active`/`inactive`) y alerta de stock bajo (`stock <= min_stock`).
  - Editar datos y precios de productos.
  - Activar y desactivar productos.
  - Registrar reposiciones o ajustes de stock auditados.
- **Ventas y kardex (`product_sales` y `product_stock_movements`)**:
  - Registrar ventas seleccionando producto activo, cantidad, método de pago (`cash`, `card`, `transfer`) y miembro opcional.
  - Descontar automáticamente existencias y registrar el movimiento de inventario dentro de una **transacción PostgreSQL (`BEGIN` / `COMMIT` / `ROLLBACK`)**.
  - Consultar historial de ventas e historial de movimientos de inventario por producto.

---

## 3. Usuarios y permisos (Roles)

| Rol | Catálogo y ajustes de stock (`products`, `product_stock_movements`) | Ventas (`product_sales`) |
| :--- | :--- | :--- |
| `admin` | CRUD completo, activar/desactivar, reposición/ajuste de stock | Registrar venta, consultar historial |
| `employee` | Lectura de catálogo/inventario | Registrar venta, consultar historial |
| `instructor` | Lectura de catálogo | Sin permiso de escritura |

---

## 4. Operaciones CRUD y acciones HTTP

| Acción (`?controller=product&action=...`) | Método HTTP | Descripción |
| :--- | :--- | :--- |
| `index` | `GET` | Catálogo e inventario con indicadores de stock bajo y filtros por categoría/estado |
| `create` | `GET` | Formulario para registrar nuevo producto |
| `store` | `POST` | Crea producto en `products` (y movimiento inicial si `stock > 0`) |
| `edit` | `GET` | Formulario de edición de producto (`id`) |
| `update` | `POST` | Actualiza datos del producto (sin alterar `stock` arbitrariamente fuera de movimientos) |
| `toggleStatus` | `POST` | Activa o desactiva un producto (`active` <-> `inactive`) |
| `restockForm` | `GET` | Formulario para reposición o ajuste controlado de inventario |
| `restockStore` | `POST` | Transacción: actualiza `products.stock` e inserta en `product_stock_movements` |
| `saleForm` | `GET` | Formulario para registrar venta de producto |
| `saleStore` | `POST` | Transacción atómica: bloquea producto, valida stock, descuenta, inserta venta y movimiento |
| `sales` | `GET` | Historial de ventas filtrable por fecha, producto o miembro |
| `movements` | `GET` | Kardex / historial de movimientos de stock (`product_id`) |

---

## 5. Reglas de negocio

1. **Atomicidad y control de concurrencia en ventas (obligatorio)**:
   - Toda venta se ejecuta dentro de una transacción PDO (`beginTransaction()` / `commit()` / `rollBack()`):
     1. `SELECT id, price, stock, status FROM products WHERE id = :id FOR UPDATE` (bloqueo pesimista de fila en PostgreSQL).
     2. Verificar que el producto existe y `status === 'active'`.
     3. Verificar que `stock >= quantity`. Si no alcanza, ejecutar `rollBack()` y devolver error controlado.
     4. Calcular `unit_price = product.price` y `total_amount = unit_price * quantity` **en el servidor** (nunca aceptar el total calculado desde el navegador).
     5. Actualizar `UPDATE products SET stock = stock - :quantity, updated_at = CURRENT_TIMESTAMP WHERE id = :id`.
     6. Insertar fila en `product_sales`.
     7. Insertar fila en `product_stock_movements` (`movement_type = 'sale'`, `quantity_change = -quantity`, `stock_before`, `stock_after`).
     8. Confirmar con `commit()`.
2. **Prohibición de sobreventa**: respaldada por la validación transaccional + `CHECK (stock >= 0)` en PostgreSQL.
3. **Productos inactivos no vendibles**: un producto con `status = 'inactive'` no puede venderse, pero su historial de ventas permanece visible.
4. **Trazabilidad de inventario**: el stock solo cambia a través de operaciones controladas (alta inicial, venta o reposición/ajuste) que generan registro en `product_stock_movements`.
5. **Miembro opcional en ventas**: una venta puede vincularse a un `member_id` existente o dejarse `NULL` para venta directa en mostrador.

---

## 6. Validaciones (Servidor obligatorio)

- **Producto (`products`)**:
  - `sku`: requerido, 2–40 caracteres, único.
  - `name`: requerido, 2–120 caracteres.
  - `category`: requerido, 2–60 caracteres.
  - `price`: decimal `>= 0.00`.
  - `stock` (alta): entero `>= 0`.
  - `min_stock`: entero `>= 0`.
  - `status`: lista blanca `['active', 'inactive']`.
- **Venta (`product_sales`)**:
  - `product_id`: entero positivo existente y activo.
  - `member_id`: opcional; si se envía, entero positivo existente en `members`.
  - `quantity`: entero estrictamente `> 0` y `<= stock` disponible.
  - `payment_method`: lista blanca `['cash', 'card', 'transfer']`.
- **Reposición / ajuste (`product_stock_movements`)**:
  - `movement_type`: lista blanca `['restock', 'adjustment']` (`'sale'` reservado al flujo de venta).
  - `quantity_change`: entero distinto de `0` tal que `stock_before + quantity_change >= 0`.
- Verificación obligatoria de método `POST` y token CSRF en todas las mutaciones.

---

## 7. Relaciones con módulos existentes

- **`members`**: relación opcional `1:N` hacia `product_sales(member_id)` (`ON DELETE SET NULL`).
- **`users`**: relación opcional `1:N` hacia `product_sales(sold_by_user_id)` y `product_stock_movements(user_id)` (`ON DELETE SET NULL`).
- Reutiliza las mismas convenciones de `payment_method` (`cash`, `card`, `transfer`) y `DECIMAL(10, 2)` del módulo `payments`.

---

## 8. Diseño de datos

### Tablas propuestas

#### `products`
- **PK**: `id SERIAL PRIMARY KEY`
- **Campos**: `sku VARCHAR(40) NOT NULL`, `name VARCHAR(120) NOT NULL`, `category VARCHAR(60) NOT NULL`, `description TEXT`, `price DECIMAL(10, 2) NOT NULL`, `stock INTEGER NOT NULL DEFAULT 0`, `min_stock INTEGER NOT NULL DEFAULT 5`, `status VARCHAR(20) NOT NULL DEFAULT 'active'`, `created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`, `updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`.
- **Restricciones**: `UNIQUE (sku)`, `CHECK (price >= 0)`, `CHECK (stock >= 0)`, `CHECK (min_stock >= 0)`, `CHECK (status IN ('active', 'inactive'))`.
- **Índices**: PK en `id`, `UNIQUE` en `sku`, `idx_products_category_status (category, status)`.

#### `product_sales`
- **PK**: `id SERIAL PRIMARY KEY`
- **FKs**:
  - `product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE RESTRICT`
  - `member_id INTEGER NULL REFERENCES members(id) ON DELETE SET NULL`
  - `sold_by_user_id INTEGER NULL REFERENCES users(id) ON DELETE SET NULL`
- **Campos**: `quantity INTEGER NOT NULL`, `unit_price DECIMAL(10, 2) NOT NULL`, `total_amount DECIMAL(10, 2) NOT NULL`, `payment_method VARCHAR(50) NOT NULL DEFAULT 'cash'`, `sale_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`, `notes TEXT`.
- **Restricciones**: `CHECK (quantity > 0)`, `CHECK (unit_price >= 0)`, `CHECK (total_amount >= 0)`, `CHECK (payment_method IN ('cash', 'card', 'transfer'))`.
- **Índices**: `idx_product_sales_date (sale_date DESC)`, `idx_product_sales_product_member (product_id, member_id)`.

#### `product_stock_movements`
- **PK**: `id SERIAL PRIMARY KEY`
- **FKs**:
  - `product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE RESTRICT`
  - `sale_id INTEGER NULL REFERENCES product_sales(id) ON DELETE SET NULL`
  - `user_id INTEGER NULL REFERENCES users(id) ON DELETE SET NULL`
- **Campos**: `movement_type VARCHAR(20) NOT NULL`, `quantity_change INTEGER NOT NULL`, `stock_before INTEGER NOT NULL`, `stock_after INTEGER NOT NULL`, `reason VARCHAR(255)`, `created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`.
- **Restricciones**: `CHECK (movement_type IN ('restock', 'sale', 'adjustment'))`, `CHECK (quantity_change <> 0)`, `CHECK (stock_before >= 0)`, `CHECK (stock_after >= 0)`.
- **Índices**: `idx_stock_movements_product_date (product_id, created_at DESC)`.

---

## 9. Estructura MVC

- **Controlador**: `controllers/ProductController.php` (`class ProductController`).
- **Modelos**:
  - `models/Product.php` (`class Product`): CRUD de productos, alertas de stock bajo, cambio de estado.
  - `models/ProductSale.php` (`class ProductSale`): ejecución de venta transaccional (`BEGIN`/`FOR UPDATE`/`COMMIT`/`ROLLBACK`) y consulta de historial.
  - `models/ProductStockMovement.php` (`class ProductStockMovement`): reposición/ajuste transaccional y consulta de kardex.
- **Vistas**:
  - `views/products/index.php` (inventario, categoría, estado y alerta visual de stock bajo).
  - `views/products/create.php`.
  - `views/products/edit.php`.
  - `views/products/restock.php` (reposición/ajuste de stock).
  - `views/products/sale.php` (formulario de venta).
  - `views/products/sales.php` (historial de ventas).
  - `views/products/movements.php` (kardex de movimientos por producto).

---

## 10. Casos de uso principales

1. **CU-PRO-01**: El administrador registra el producto `SUP-001` "Proteína Whey 2lb" en categoría "Suplementos", precio 45.00 y stock 10.
2. **CU-PRO-02**: El empleado registra una venta de 2 unidades a un miembro con tarjeta; el sistema descuenta stock a 8, guarda la venta por 90.00 y registra el movimiento `-2`.
3. **CU-PRO-03**: El empleado intenta vender 9 unidades cuando quedan 8; la transacción se revierte (`ROLLBACK`) y el stock permanece intacto en 8.
4. **CU-PRO-04**: El administrador registra una reposición de `+15` unidades, dejando constancia en el kardex.

---

## 11. Casos de prueba

| ID | Escenario | Resultado esperado |
| :--- | :--- | :--- |
| **CP-PRO-01** | Crear producto con `sku` único, `price >= 0`, `stock = 10` | Inserta en `products` y registra movimiento inicial si aplica. |
| **CP-PRO-02** | Registrar venta válida (`quantity = 3`, `stock = 10`) | Stock queda en `7`, se crea fila en `product_sales` con `total_amount` calculado en servidor y movimiento `-3` en `product_stock_movements`. |
| **CP-PRO-03** | Intentar vender `quantity = 11` con `stock = 10` | Rechaza con mensaje "Stock insuficiente"; `ROLLBACK`; no inserta venta ni altera stock. |
| **CP-PRO-04** | Simular fallo intermedio durante la transacción de venta | `ROLLBACK` completo: ni el stock cambia ni queda venta huérfana. |
| **CP-PRO-05** | Intentar vender producto `inactive` | Servidor rechaza la operación. |
| **CP-PRO-06** | Intentar manipular el monto en el formulario POST | El servidor ignora montos externos y recalcula `unit_price * quantity` desde BD. |
| **CP-PRO-07** | Intentar crear producto o ajustar stock con rol `employee` o `instructor` | Servidor responde `HTTP 403 Forbidden`. |
