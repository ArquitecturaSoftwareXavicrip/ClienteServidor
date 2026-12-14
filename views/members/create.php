<?php
require __DIR__ . '/../layouts/header.php';
?>

<h2>Nuevo Miembro</h2>

<form method="POST" action="/index.php?controller=member&amp;action=store" class="form">
    <?php echo Security::csrfField(); ?>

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
        <label for="registration_date">Fecha de Inscripción <span aria-hidden="true">*</span></label>
        <input type="date"
               id="registration_date"
               name="registration_date"
               required
               value="<?php echo Security::e($formData['registration_date'] ?? date('Y-m-d')); ?>"
               class="<?php echo isset($errors['registration_date']) ? 'error' : ''; ?>">
        <?php if (isset($errors['registration_date'])): ?>
            <span class="error-message"><?php echo Security::e($errors['registration_date']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar miembro</button>
        <a href="/index.php?controller=member&amp;action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
