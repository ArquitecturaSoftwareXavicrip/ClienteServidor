<?php
require __DIR__ . '/../layouts/header.php';
?>

<section class="auth-wrapper">
    <form method="POST" action="/index.php?controller=auth&amp;action=login" class="form auth-form" aria-labelledby="login-heading">
        <?php echo Security::csrfField(); ?>

        <h2 id="login-heading">Iniciar Sesión</h2>
        <p class="form-hint">Ingresa con tu cuenta autorizada del gimnasio.</p>

        <?php if (isset($errors['credentials'])): ?>
            <div class="alert alert-error" role="alert">
                <?php echo Security::e($errors['credentials']); ?>
            </div>
        <?php endif; ?>

        <div class="form-group">
            <label for="email">Correo electrónico <span aria-hidden="true">*</span></label>
            <input type="email"
                   id="email"
                   name="email"
                   required
                   autocomplete="username"
                   spellcheck="false"
                   autocapitalize="none"
                   enterkeyhint="next"
                   value="<?php echo Security::e($oldEmail ?? ''); ?>"
                   class="<?php echo isset($errors['email']) ? 'error' : ''; ?>"
                   <?php echo isset($errors['email']) ? 'aria-invalid="true" aria-describedby="email-error"' : ''; ?>>
            <?php if (isset($errors['email'])): ?>
                <span id="email-error" class="error-message"><?php echo Security::e($errors['email']); ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="password">Contraseña <span aria-hidden="true">*</span></label>
            <div class="password-row">
                <input type="password"
                       id="password"
                       name="password"
                       required
                       autocomplete="current-password"
                       enterkeyhint="done"
                       class="<?php echo isset($errors['password']) ? 'error' : ''; ?>"
                       <?php echo isset($errors['password']) ? 'aria-invalid="true" aria-describedby="password-error"' : ''; ?>>
                <button type="button"
                        class="btn btn-secondary btn-toggle-password"
                        data-toggle-password="password"
                        aria-pressed="false"
                        aria-label="Mostrar contraseña">Mostrar</button>
            </div>
            <?php if (isset($errors['password'])): ?>
                <span id="password-error" class="error-message"><?php echo Security::e($errors['password']); ?></span>
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Iniciar sesión</button>
        </div>
    </form>
</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
