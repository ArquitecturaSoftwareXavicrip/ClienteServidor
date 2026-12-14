<?php
require __DIR__ . '/../layouts/header.php';
?>

<h2>Editar Instructor</h2>

<form method="POST" action="/index.php?controller=instructor&amp;action=update" class="form">
    <?php echo Security::csrfField(); ?>
    <input type="hidden" name="id" value="<?php echo Security::e($formData['id'] ?? ''); ?>">

    <div class="form-group">
        <label for="name">Nombre <span aria-hidden="true">*</span></label>
        <input type="text"
               id="name"
               name="name"
               required
               maxlength="100"
               autocomplete="name"
               value="<?php echo Security::e($formData['name'] ?? ''); ?>"
               class="<?php echo isset($errors['name']) ? 'error' : ''; ?>">
        <?php if (isset($errors['name'])): ?>
            <span class="error-message"><?php echo Security::e($errors['name']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="email">Email <span aria-hidden="true">*</span></label>
        <input type="email"
               id="email"
               name="email"
               required
               maxlength="100"
               autocomplete="email"
               spellcheck="false"
               value="<?php echo Security::e($formData['email'] ?? ''); ?>"
               class="<?php echo isset($errors['email']) ? 'error' : ''; ?>">
        <?php if (isset($errors['email'])): ?>
            <span class="error-message"><?php echo Security::e($errors['email']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="phone">Teléfono</label>
        <input type="tel"
               id="phone"
               name="phone"
               maxlength="20"
               autocomplete="tel"
               value="<?php echo Security::e($formData['phone'] ?? ''); ?>"
               class="<?php echo isset($errors['phone']) ? 'error' : ''; ?>">
        <?php if (isset($errors['phone'])): ?>
            <span class="error-message"><?php echo Security::e($errors['phone']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="specialization">Especialización</label>
        <input type="text"
               id="specialization"
               name="specialization"
               maxlength="100"
               value="<?php echo Security::e($formData['specialization'] ?? ''); ?>"
               class="<?php echo isset($errors['specialization']) ? 'error' : ''; ?>">
        <?php if (isset($errors['specialization'])): ?>
            <span class="error-message"><?php echo Security::e($errors['specialization']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="hire_date">Fecha de Contratación <span aria-hidden="true">*</span></label>
        <input type="date"
               id="hire_date"
               name="hire_date"
               required
               value="<?php echo Security::e($formData['hire_date'] ?? ''); ?>"
               class="<?php echo isset($errors['hire_date']) ? 'error' : ''; ?>">
        <?php if (isset($errors['hire_date'])): ?>
            <span class="error-message"><?php echo Security::e($errors['hire_date']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="user_id">Cuenta de Usuario con Rol Instructor (opcional)</label>
        <select id="user_id" name="user_id" class="<?php echo isset($errors['user_id']) ? 'error' : ''; ?>">
            <option value="">Sin cuenta vinculada</option>
            <?php foreach ($instructorUsers as $u): ?>
                <option value="<?php echo Security::e($u['id']); ?>"
                        <?php echo (string) ($formData['user_id'] ?? '') === (string) $u['id'] ? 'selected' : ''; ?>>
                    <?php echo Security::e($u['full_name'] . ' (' . $u['email'] . ')'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['user_id'])): ?>
            <span class="error-message"><?php echo Security::e($errors['user_id']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="status">Estado <span aria-hidden="true">*</span></label>
        <select id="status" name="status" required class="<?php echo isset($errors['status']) ? 'error' : ''; ?>">
            <option value="active" <?php echo ($formData['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Activo</option>
            <option value="inactive" <?php echo ($formData['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactivo</option>
        </select>
        <?php if (isset($errors['status'])): ?>
            <span class="error-message"><?php echo Security::e($errors['status']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Actualizar instructor</button>
        <a href="/index.php?controller=instructor&amp;action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
