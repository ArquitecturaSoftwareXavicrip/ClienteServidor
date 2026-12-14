<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<!-- CLIENTE: Interfaz de inicio de sesión -->
<div class="auth-wrapper">
    <div class="auth-card">
        <h2>Iniciar Sesión</h2>
        <p class="auth-subtitle">Ingrese sus credenciales para acceder al sistema de gestión del gimnasio.</p>

        <?php if (!empty($authError)): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars((string) $authError, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="/index.php?controller=auth&amp;action=authenticate" class="form" novalidate>
            <div class="form-group">
                <label for="email">Correo Electrónico *</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?php echo htmlspecialchars((string) ($email ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                    placeholder="usuario@gimnasio.local"
                    required
                    autofocus
                >
                <?php if (!empty($errors['email'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars((string) $errors['email'], ENT_QUOTES, 'UTF-8'); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="password">Contraseña *</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    value=""
                    placeholder="••••••••"
                    required
                >
                <?php if (!empty($errors['password'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars((string) $errors['password'], ENT_QUOTES, 'UTF-8'); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary" style="width: 100%;">Ingresar al Sistema</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
