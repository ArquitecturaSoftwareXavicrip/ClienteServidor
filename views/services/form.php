<?php
/**
 * Vista: Crear / Editar Servicio (CLIENTE)
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2><?php echo htmlspecialchars($service ? 'Editar Servicio' : 'Nuevo Servicio'); ?></h2>

<form method="POST" class="form"
      action="/index.php?controller=service&action=<?php echo htmlspecialchars($service ? 'update' : 'store'); ?>">
    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
    <?php if ($service): ?>
        <input type="hidden" name="id" value="<?php echo htmlspecialchars($service['id']); ?>">
    <?php endif; ?>

    <div class="form-group">
        <label for="name">Nombre *</label>
        <input type="text" id="name" name="name" required maxlength="100" value="<?php echo htmlspecialchars($old['name'] ?? ''); ?>">
        <span class="error-message"><?php echo htmlspecialchars($errors['name'] ?? ''); ?></span>
    </div>

    <div class="form-group">
        <label for="description">Descripción</label>
        <textarea id="description" name="description" rows="3" maxlength="500"><?php echo htmlspecialchars($old['description'] ?? ''); ?></textarea>
        <span class="error-message"><?php echo htmlspecialchars($errors['description'] ?? ''); ?></span>
    </div>

    <div class="form-group">
        <label for="price">Precio ($) *</label>
        <input type="number" id="price" name="price" required min="0" max="10000" step="0.01" value="<?php echo htmlspecialchars($old['price'] ?? ''); ?>">
        <span class="error-message"><?php echo htmlspecialchars($errors['price'] ?? ''); ?></span>
    </div>

    <div class="form-group">
        <label for="duration_minutes">Duración por sesión (minutos)</label>
        <input type="number" id="duration_minutes" name="duration_minutes" min="1" max="600" value="<?php echo htmlspecialchars($old['duration_minutes'] ?? ''); ?>">
        <span class="error-message"><?php echo htmlspecialchars($errors['duration_minutes'] ?? ''); ?></span>
    </div>

    <div class="form-group">
        <label for="status">Estado *</label>
        <select id="status" name="status" required>
            <?php foreach (ServiceController::STATUSES as $value => $label): ?>
                <option value="<?php echo htmlspecialchars($value); ?>" <?php echo htmlspecialchars(($old['status'] ?? '') === $value ? 'selected' : ''); ?>><?php echo htmlspecialchars($label); ?></option>
            <?php endforeach; ?>
        </select>
        <span class="error-message"><?php echo htmlspecialchars($errors['status'] ?? ''); ?></span>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="/index.php?controller=service&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
