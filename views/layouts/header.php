<?php
$currentUser = Auth::user();
$flashMessages = Security::consumeFlashes();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestión de Gimnasio</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <header class="header">
        <div class="container">
            <h1 class="logo">Gimnasio MVC</h1>
            <?php if ($currentUser !== null): ?>
                <nav class="nav" aria-label="Navegación principal">
                    <?php if (Auth::can('member', 'index')): ?>
                        <a href="/index.php?controller=member&amp;action=index" class="nav-link">Miembros</a>
                    <?php endif; ?>
                    <?php if (Auth::can('class', 'index')): ?>
                        <a href="/index.php?controller=class&amp;action=index" class="nav-link">Clases</a>
                    <?php endif; ?>
                    <?php if (Auth::can('instructor', 'index')): ?>
                        <a href="/index.php?controller=instructor&amp;action=index" class="nav-link">Instructores</a>
                    <?php endif; ?>
                    <?php if (Auth::can('payment', 'index')): ?>
                        <a href="/index.php?controller=payment&amp;action=index" class="nav-link">Pagos</a>
                    <?php endif; ?>
                    <?php if (Auth::can('user', 'index')): ?>
                        <a href="/index.php?controller=user&amp;action=index" class="nav-link">Usuarios</a>
                    <?php endif; ?>
                </nav>
                <div class="user-bar">
                    <span class="user-badge">
                        <?php echo Security::e($currentUser['full_name']); ?>
                        (<?php echo Security::e(Permissions::roleLabel($currentUser['role'])); ?>)
                    </span>
                    <form method="POST" action="/index.php?controller=auth&amp;action=logout" class="inline-form">
                        <?php echo Security::csrfField(); ?>
                        <button type="submit" class="btn btn-sm btn-secondary">Salir</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </header>

    <main class="main container">
        <?php foreach ($flashMessages as $flash): ?>
            <?php
            $alertClass = 'alert-info';
            if ($flash['type'] === 'success') {
                $alertClass = 'alert-success';
            } elseif ($flash['type'] === 'error') {
                $alertClass = 'alert-error';
            } elseif ($flash['type'] === 'warning') {
                $alertClass = 'alert-warning';
            }
            ?>
            <div class="alert <?php echo Security::e($alertClass); ?>" role="status" aria-live="polite">
                <?php echo Security::e($flash['message']); ?>
            </div>
        <?php endforeach; ?>
