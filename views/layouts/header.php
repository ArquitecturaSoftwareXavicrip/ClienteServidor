<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestión de Gimnasio</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <!-- CLIENTE: Esta es la interfaz que el usuario ve en su navegador -->
    <header class="header">
        <div class="container">
            <h1 class="logo">🏋️ Gimnasio MVC</h1>
            <?php
            // El menú solo muestra lo que el rol puede usar; la autorización real la hace el SERVIDOR (router)
            $navUser = SecureController::user();
            $navLinks = [
                'member' => 'Miembros', 'class' => 'Clases', 'payment' => 'Pagos',
                'routine' => 'Rutinas', 'exercise' => 'Ejercicios', 'workout' => 'Entrenamientos',
                'service' => 'Servicios', 'locker' => 'Casilleros', 'diet' => 'Alimentación',
                'product' => 'Productos', 'user' => 'Accesos',
            ];
            ?>
            <?php if ($navUser): ?>
            <nav class="nav">
                <?php foreach ($navLinks as $navController => $navLabel): ?>
                    <?php if (Permissions::can($navUser['role'], $navController)): ?>
                        <a href="/index.php?controller=<?php echo htmlspecialchars($navController); ?>&action=index" class="nav-link"><?php echo htmlspecialchars($navLabel); ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>
            <div class="user-box">
                <span><?php echo htmlspecialchars($navUser['full_name'] . ' · ' . Permissions::ROLES[$navUser['role']]); ?></span>
                <a href="/index.php?controller=auth&action=password" class="nav-link">Contraseña</a>
                <form method="POST" action="/index.php?controller=auth&action=logout" style="display:inline">
                    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
                    <button type="submit" class="btn btn-sm btn-secondary">Salir</button>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </header>
    
    <main class="main container">
        <!-- Mensajes de éxito/error del SERVIDOR al CLIENTE -->
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <?php
                $messages = [
                    'created' => 'Registro creado exitosamente',
                    'updated' => 'Registro actualizado exitosamente',
                    'deleted' => 'Registro eliminado exitosamente'
                ];
                echo $messages[$_GET['success']] ?? 'Operación exitosa';
                ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error">
                <?php
                $messages = [
                    'not_found' => 'Registro no encontrado',
                    'delete_failed' => 'Error al eliminar el registro'
                ];
                echo $messages[$_GET['error']] ?? 'Ha ocurrido un error';
                ?>
            </div>
        <?php endif; ?>




