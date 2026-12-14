<?php
/**
 * Vista: Inventario de productos (CLIENTE)
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Gestión de Productos</h2>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endforeach; ?>

<div class="actions">
    <a href="/index.php?controller=product&action=create" class="btn btn-primary">➕ Nuevo Producto</a>
    <a href="/index.php?controller=product&action=sales" class="btn btn-secondary">🛒 Ventas</a>
</div>

<form method="GET" action="/index.php" class="filters">
    <input type="hidden" name="controller" value="product">
    <input type="hidden" name="action" value="index">
    <select name="category" aria-label="Categoría">
        <option value="">Todas las categorías</option>
        <?php foreach (ProductController::CATEGORIES as $value => $label): ?>
            <option value="<?php echo htmlspecialchars($value); ?>" <?php echo htmlspecialchars($category === $value ? 'selected' : ''); ?>><?php echo htmlspecialchars($label); ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-secondary">Filtrar</button>
</form>

<table class="table">
    <thead>
        <tr><th>Producto</th><th>Categoría</th><th>Precio</th><th>Stock</th><th>Estado</th><th>Reponer</th><th>Acciones</th></tr>
    </thead>
    <tbody>
        <?php if (empty($products)): ?>
            <tr><td colspan="7" class="text-center">No hay productos registrados</td></tr>
        <?php endif; ?>
        <?php foreach ($products as $product): ?>
            <tr>
                <td>
                    <?php echo htmlspecialchars($product['name']); ?>
                    <?php if ($product['description']): ?>
                        <br><small class="muted"><?php echo htmlspecialchars($product['description']); ?></small>
                    <?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars(ProductController::CATEGORIES[$product['category']]); ?></td>
                <td>$<?php echo htmlspecialchars(number_format((float) $product['price'], 2)); ?></td>
                <td>
                    <?php echo htmlspecialchars($product['stock']); ?>
                    <?php if ($product['stock'] <= $product['min_stock']): ?>
                        <span class="badge badge-warning">Stock bajo</span>
                    <?php endif; ?>
                </td>
                <td>
                    <span class="badge <?php echo htmlspecialchars($product['active'] ? 'badge-success' : 'badge-warning'); ?>"><?php echo htmlspecialchars($product['active'] ? 'Activo' : 'Inactivo'); ?></span>
                </td>
                <td>
                    <form method="POST" action="/index.php?controller=product&action=restock" class="plan-actions">
                        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($product['id']); ?>">
                        <input type="number" name="quantity" min="1" max="10000" required aria-label="Cantidad a reponer" style="width:5rem">
                        <button type="submit" class="btn btn-sm btn-primary">+</button>
                    </form>
                </td>
                <td class="actions-cell">
                    <a href="/index.php?controller=product&action=edit&id=<?php echo htmlspecialchars($product['id']); ?>" class="btn btn-sm btn-secondary">Editar</a>
                    <form method="POST" action="/index.php?controller=product&action=delete" style="display:inline"
                          onsubmit="return confirm('¿Eliminar este producto?')">
                        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($product['id']); ?>">
                        <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
