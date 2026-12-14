<?php
/**
 * Vista: Cambiar contraseña (CLIENTE)
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Cambiar contraseña</h2>

<?php if ($forced): ?>
    <div class="alert alert-error">Debe cambiar su contraseña temporal antes de continuar.</div>
<?php endif; ?>

<form method="POST" action="/index.php?controller=auth&action=changePassword" class="form">
    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
    <div class="form-group">
        <label for="current">Contraseña actual *</label>
        <input type="password" id="current" name="current" required autocomplete="current-password">
        <span class="error-message"><?php echo htmlspecialchars($errors['current'] ?? ''); ?></span>
    </div>
    <div class="form-group">
        <label for="new">Nueva contraseña * (8 o más caracteres, letras y números)</label>
        <input type="password" id="new" name="new" required minlength="8" maxlength="72" autocomplete="new-password">
        <span class="error-message"><?php echo htmlspecialchars($errors['new'] ?? ''); ?></span>
    </div>
    <div class="form-group">
        <label for="confirm">Repetir nueva contraseña *</label>
        <input type="password" id="confirm" name="confirm" required minlength="8" maxlength="72" autocomplete="new-password">
        <span class="error-message"><?php echo htmlspecialchars($errors['confirm'] ?? ''); ?></span>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
