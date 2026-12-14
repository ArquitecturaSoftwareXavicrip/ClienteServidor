<?php
/**
 * Vista: Crear / Editar Dieta (CLIENTE)
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2><?php echo htmlspecialchars($diet ? 'Editar Dieta' : 'Nueva Dieta'); ?></h2>

<form method="POST" class="form"
      action="/index.php?controller=diet&action=<?php echo htmlspecialchars($diet ? 'update' : 'store'); ?>">
    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
    <?php if ($diet): ?>
        <input type="hidden" name="id" value="<?php echo htmlspecialchars($diet['id']); ?>">
    <?php endif; ?>

    <div class="form-group">
        <label for="name">Nombre *</label>
        <input type="text" id="name" name="name" required maxlength="100" value="<?php echo htmlspecialchars($old['name'] ?? ''); ?>">
        <span class="error-message"><?php echo htmlspecialchars($errors['name'] ?? ''); ?></span>
    </div>

    <div class="form-group">
        <label for="goal">Objetivo *</label>
        <input type="text" id="goal" name="goal" required maxlength="150" placeholder="Ej: Bajar de peso"
               value="<?php echo htmlspecialchars($old['goal'] ?? ''); ?>">
        <span class="error-message"><?php echo htmlspecialchars($errors['goal'] ?? ''); ?></span>
    </div>

    <div class="form-group">
        <label for="daily_calories">Meta de calorías diarias (kcal) *</label>
        <input type="number" id="daily_calories" name="daily_calories" required min="800" max="6000"
               value="<?php echo htmlspecialchars($old['daily_calories'] ?? '2000'); ?>">
        <span class="error-message"><?php echo htmlspecialchars($errors['daily_calories'] ?? ''); ?></span>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="/index.php?controller=diet&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
