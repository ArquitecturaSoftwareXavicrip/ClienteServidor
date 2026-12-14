<?php
require __DIR__ . '/../layouts/header.php';
?>

<h2>Nuevo Usuario</h2>

<form method="POST" action="/index.php?controller=user&amp;action=store" class="form">
    <?php echo Security::csrfField(); ?>

    <div class="form-group">
        <label for="full_name">Nombre Completo <span aria-hidden="true">*</span></label>
        <input type="text"
               id="full_name"
               name="full_name"
               required
               maxlength="100"
               autocomplete="name"
               value="<?php echo Security::e($formData['full_name'] ?? ''); ?>"
               class="<?php echo isset($errors['full_name']) ? 'error' : ''; ?>">
        <?php if (isset($errors['full_name'])): ?>
            <span class="error-message"><?php echo Security::e($errors['full_name']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="email">Correo Electrónico <span aria-hidden="true">*</span></label>
        <input type="email"
               id="email"
               name="email"
               required
               maxlength="120"
               autocomplete="username"
               spellcheck="false"
               value="<?php echo Security::e($formData['email'] ?? ''); ?>"
               class="<?php echo isset($errors['email']) ? 'error' : ''; ?>">
        <?php if (isset($errors['email'])): ?>
            <span class="error-message"><?php echo Security::e($errors['email']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="password">Contraseña <span aria-hidden="true">*</span></label>
        <div class="password-row">
            <input type="password"
                   id="password"
                   name="password"
                   required
                   minlength="8"
                   autocomplete="new-password"
                   aria-describedby="password-help"
                   class="<?php echo isset($errors['password']) ? 'error' : ''; ?>">
            <button type="button"
                    class="btn btn-secondary btn-toggle-password"
                    data-toggle-password="password"
                    aria-pressed="false">Mostrar</button>
        </div>
        <span id="password-help" class="form-hint">Mínimo 8 caracteres, incluyendo letras y números.</span>
        <?php if (isset($errors['password'])): ?>
            <span class="error-message"><?php echo Security::e($errors['password']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="role">Rol <span aria-hidden="true">*</span></label>
        <select id="role" name="role" required class="<?php echo isset($errors['role']) ? 'error' : ''; ?>">
            <?php foreach (Permissions::allRoles() as $roleOption): ?>
                <option value="<?php echo Security::e($roleOption); ?>"
                        <?php echo ($formData['role'] ?? '') === $roleOption ? 'selected' : ''; ?>>
                    <?php echo Security::e(Permissions::roleLabel($roleOption)); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['role'])): ?>
            <span class="error-message"><?php echo Security::e($errors['role']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="status">Estado <span aria-hidden="true">*</span></label>
        <select id="status" name="status" required>
            <option value="active" <?php echo ($formData['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Activo</option>
            <option value="inactive" <?php echo ($formData['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactivo</option>
        </select>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar usuario</button>
        <a href="/index.php?controller=user&amp;action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
