<?php
/**
 * Vista: Inicio de sesión (CLIENTE). Solo envía usuario y contraseña; el SERVIDOR decide.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Iniciar sesión</h2>

<?php if (isset($_GET['bye'])): ?>
    <div class="alert alert-success">Sesión cerrada</div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<form method="POST" action="/index.php?controller=auth&action=authenticate" class="form">
    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
    <div class="form-group">
        <label for="username">Usuario</label>
        <input type="text" id="username" name="username" required maxlength="50" autocomplete="username" autofocus value="<?php echo htmlspecialchars($username); ?>">
    </div>
    <div class="form-group">
        <label for="password">Contraseña</label>
        <input type="password" id="password" name="password" required maxlength="72" autocomplete="current-password">
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Ingresar</button>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
