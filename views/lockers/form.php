<?php
/**
 * Vista: Crear / Editar Casillero (CLIENTE)
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2><?php echo htmlspecialchars($locker ? 'Editar Casillero' : 'Nuevo Casillero'); ?></h2>

<form method="POST" class="form"
      action="/index.php?controller=locker&action=<?php echo htmlspecialchars($locker ? 'update' : 'store'); ?>">
    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
    <?php if ($locker): ?>
        <input type="hidden" name="id" value="<?php echo htmlspecialchars($locker['id']); ?>">
    <?php endif; ?>

    <div class="form-group">
        <label for="code">Código *</label>
        <input type="text" id="code" name="code" required maxlength="10" placeholder="Ej: H-03" value="<?php echo htmlspecialchars($old['code'] ?? ''); ?>">
        <span class="error-message"><?php echo htmlspecialchars($errors['code'] ?? ''); ?></span>
    </div>

    <div class="form-group">
        <label for="zone">Zona *</label>
        <select id="zone" name="zone" required>
            <?php foreach (LockerController::ZONES as $value => $label): ?>
                <option value="<?php echo htmlspecialchars($value); ?>" <?php echo htmlspecialchars(($old['zone'] ?? '') === $value ? 'selected' : ''); ?>><?php echo htmlspecialchars($label); ?></option>
            <?php endforeach; ?>
        </select>
        <span class="error-message"><?php echo htmlspecialchars($errors['zone'] ?? ''); ?></span>
    </div>

    <div class="form-group">
        <label for="size">Tamaño *</label>
        <select id="size" name="size" required>
            <?php foreach (LockerController::SIZES as $value => $label): ?>
                <option value="<?php echo htmlspecialchars($value); ?>" <?php echo htmlspecialchars(($old['size'] ?? '') === $value ? 'selected' : ''); ?>><?php echo htmlspecialchars($label); ?></option>
            <?php endforeach; ?>
        </select>
        <span class="error-message"><?php echo htmlspecialchars($errors['size'] ?? ''); ?></span>
    </div>

    <div class="form-group">
        <label for="monthly_price">Precio mensual ($) *</label>
        <input type="number" id="monthly_price" name="monthly_price" required min="0" max="1000" step="0.01" value="<?php echo htmlspecialchars($old['monthly_price'] ?? ''); ?>">
        <span class="error-message"><?php echo htmlspecialchars($errors['monthly_price'] ?? ''); ?></span>
    </div>

    <div class="form-group">
        <label>
            <input type="checkbox" name="under_maintenance" value="1" <?php echo htmlspecialchars(!empty($old['under_maintenance']) ? 'checked' : ''); ?>>
            En mantenimiento (no se puede alquilar)
        </label>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="/index.php?controller=locker&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
