<?php
require __DIR__ . '/../layouts/header.php';
?>

<section class="error-card" role="alert">
    <h2>Error <?php echo Security::e($errorCode ?? 500); ?> — <?php echo Security::e($errorTitle ?? 'Error'); ?></h2>
    <p><?php echo Security::e($errorMessage ?? 'Ocurrió un error al procesar la solicitud.'); ?></p>
    <div class="form-actions">
        <?php if (Auth::check()): ?>
            <a href="/index.php?controller=member&amp;action=index" class="btn btn-primary">Volver al inicio</a>
        <?php else: ?>
            <a href="/index.php?controller=auth&amp;action=loginForm" class="btn btn-primary">Ir a iniciar sesión</a>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
