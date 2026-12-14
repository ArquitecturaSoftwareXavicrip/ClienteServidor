<?php
/**
 * Vista: Ventas de productos (CLIENTE)
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Ventas de Productos</h2>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endforeach; ?>

<div class="actions">
    <a href="/index.php?controller=product&action=index" class="btn btn-secondary">📦 Inventario</a>
</div>

<h3>Registrar venta</h3>
<form method="POST" action="/index.php?controller=product&action=sell" class="filters">
    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
    <select name="product_id" aria-label="Producto" required>
        <option value="">Producto</option>
        <?php foreach ($products as $product): ?>
            <option value="<?php echo htmlspecialchars($product['id']); ?>" <?php echo htmlspecialchars((string) ($old['product_id'] ?? '') === (string) $product['id'] ? 'selected' : ''); ?>>
                <?php echo htmlspecialchars($product['name'] . ' · $' . number_format((float) $product['price'], 2) . ' · stock ' . $product['stock']); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <input type="number" name="quantity" aria-label="Cantidad" min="1" max="1000" required value="<?php echo htmlspecialchars($old['quantity'] ?? '1'); ?>">
    <select name="member_id" aria-label="Miembro">
        <option value="">Cliente sin membresía</option>
        <?php foreach ($members as $member): ?>
            <option value="<?php echo htmlspecialchars($member['id']); ?>" <?php echo htmlspecialchars((string) ($old['member_id'] ?? '') === (string) $member['id'] ? 'selected' : ''); ?>><?php echo htmlspecialchars($member['name']); ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary">Vender</button>
</form>

<h3>Ventas del día</h3>
<form method="GET" action="/index.php" class="filters">
    <input type="hidden" name="controller" value="product">
    <input type="hidden" name="action" value="sales">
    <input type="date" name="date" aria-label="Fecha" value="<?php echo htmlspecialchars($date); ?>">
    <button type="submit" class="btn btn-secondary">Ver</button>
    <strong>Total: $<?php echo htmlspecialchars(number_format($total, 2)); ?></strong>
</form>

<table class="table">
    <thead><tr><th>Hora</th><th>Producto</th><th>Cantidad</th><th>Precio unitario</th><th>Total</th><th>Miembro</th></tr></thead>
    <tbody>
        <?php if (empty($sales)): ?>
            <tr><td colspan="6" class="text-center">Sin ventas en esta fecha</td></tr>
        <?php endif; ?>
        <?php foreach ($sales as $sale): ?>
            <tr>
                <td><?php echo htmlspecialchars(substr($sale['sold_at'], 11, 5)); ?></td>
                <td><?php echo htmlspecialchars($sale['product_name']); ?></td>
                <td><?php echo htmlspecialchars($sale['quantity']); ?></td>
                <td>$<?php echo htmlspecialchars(number_format((float) $sale['unit_price'], 2)); ?></td>
                <td>$<?php echo htmlspecialchars(number_format((float) $sale['total'], 2)); ?></td>
                <td><?php echo htmlspecialchars($sale['member_name'] ?? '—'); ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
