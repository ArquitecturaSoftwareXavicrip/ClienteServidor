<?php
/**
 * Vista: Crear / Editar Producto (CLIENTE)
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2><?php echo htmlspecialchars($product ? 'Editar Producto' : 'Nuevo Producto'); ?></h2>

<form method="POST" class="form"
      action="/index.php?controller=product&action=<?php echo htmlspecialchars($product ? 'update' : 'store'); ?>">
    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
    <?php if ($product): ?>
        <input type="hidden" name="id" value="<?php echo htmlspecialchars($product['id']); ?>">
    <?php endif; ?>

    <div class="form-group">
        <label for="name">Nombre *</label>
        <input type="text" id="name" name="name" required maxlength="100" value="<?php echo htmlspecialchars($old['name'] ?? ''); ?>">
        <span class="error-message"><?php echo htmlspecialchars($errors['name'] ?? ''); ?></span>
    </div>

    <div class="form-group">
        <label for="category">Categoría *</label>
        <select id="category" name="category" required>
            <?php foreach (ProductController::CATEGORIES as $value => $label): ?>
                <option value="<?php echo htmlspecialchars($value); ?>" <?php echo htmlspecialchars(($old['category'] ?? '') === $value ? 'selected' : ''); ?>><?php echo htmlspecialchars($label); ?></option>
            <?php endforeach; ?>
        </select>
        <span class="error-message"><?php echo htmlspecialchars($errors['category'] ?? ''); ?></span>
    </div>

    <div class="form-group">
        <label for="price">Precio de venta ($) *</label>
        <input type="number" id="price" name="price" required min="0" max="10000" step="0.01" value="<?php echo htmlspecialchars($old['price'] ?? ''); ?>">
        <span class="error-message"><?php echo htmlspecialchars($errors['price'] ?? ''); ?></span>
    </div>

    <div class="form-group">
        <label for="stock">Stock<?php echo $product ? ' actual (cambia con ventas y reposiciones)' : ' inicial *'; ?></label>
        <input type="number" id="stock" name="stock" min="0" max="100000" <?php echo $product ? 'disabled' : 'required'; ?> value="<?php echo htmlspecialchars($old['stock'] ?? '0'); ?>">
        <span class="error-message"><?php echo htmlspecialchars($errors['stock'] ?? ''); ?></span>
    </div>

    <div class="form-group">
        <label for="min_stock">Stock mínimo (alerta) *</label>
        <input type="number" id="min_stock" name="min_stock" required min="0" max="10000" value="<?php echo htmlspecialchars($old['min_stock'] ?? '5'); ?>">
        <span class="error-message"><?php echo htmlspecialchars($errors['min_stock'] ?? ''); ?></span>
    </div>

    <div class="form-group">
        <label for="description">Descripción</label>
        <textarea id="description" name="description" rows="3" maxlength="500"><?php echo htmlspecialchars($old['description'] ?? ''); ?></textarea>
        <span class="error-message"><?php echo htmlspecialchars($errors['description'] ?? ''); ?></span>
    </div>

    <div class="form-group">
        <label>
            <input type="checkbox" name="active" value="1" <?php echo htmlspecialchars(!empty($old['active']) ? 'checked' : ''); ?>>
            Activo (disponible para la venta)
        </label>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="/index.php?controller=product&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
