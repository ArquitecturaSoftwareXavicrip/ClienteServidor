<?php
/**
 * Vista: Crear / Editar Usuario (CLIENTE)
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2><?php echo htmlspecialchars($user ? 'Editar Usuario: ' . $user['username'] : 'Nuevo Usuario'); ?></h2>

<form method="POST" class="form" autocomplete="off"
      action="/index.php?controller=user&action=<?php echo htmlspecialchars($user ? 'update' : 'store'); ?>">
    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
    <?php if ($user): ?>
        <input type="hidden" name="id" value="<?php echo htmlspecialchars($user['id']); ?>">
    <?php else: ?>
        <div class="form-group">
            <label for="username">Usuario *</label>
            <input type="text" id="username" name="username" required maxlength="50" pattern="[A-Za-z0-9._\-]{3,50}" value="<?php echo htmlspecialchars($old['username'] ?? ''); ?>">
            <span class="error-message"><?php echo htmlspecialchars($errors['username'] ?? ''); ?></span>
        </div>
    <?php endif; ?>

    <div class="form-group">
        <label for="full_name">Nombre completo *</label>
        <input type="text" id="full_name" name="full_name" required maxlength="100" value="<?php echo htmlspecialchars($old['full_name'] ?? ''); ?>">
        <span class="error-message"><?php echo htmlspecialchars($errors['full_name'] ?? ''); ?></span>
    </div>

    <div class="form-group">
        <label for="role">Rol *</label>
        <select id="role" name="role" required>
            <?php foreach (Permissions::ROLES as $value => $label): ?>
                <option value="<?php echo htmlspecialchars($value); ?>" <?php echo htmlspecialchars(($old['role'] ?? '') === $value ? 'selected' : ''); ?>><?php echo htmlspecialchars($label); ?></option>
            <?php endforeach; ?>
        </select>
        <span class="error-message"><?php echo htmlspecialchars($errors['role'] ?? ''); ?></span>
    </div>

    <div class="form-group">
        <label for="password"><?php echo $user ? 'Nueva contraseña (vacío = no cambiar)' : 'Contraseña temporal *'; ?></label>
        <input type="password" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" <?php echo $user ? '' : 'required'; ?>>
        <span class="error-message"><?php echo htmlspecialchars($errors['password'] ?? ''); ?></span>
        <small class="muted">Mínimo 8 caracteres con letras y números. El usuario deberá cambiarla al ingresar.</small>
    </div>

    <?php if ($user): ?>
        <div class="form-group">
            <label>
                <input type="checkbox" name="active" value="1" <?php echo htmlspecialchars(!empty($old['active']) ? 'checked' : ''); ?>>
                Activo (puede iniciar sesión)
            </label>
        </div>
    <?php endif; ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="/index.php?controller=user&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
