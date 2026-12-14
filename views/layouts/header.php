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
    <?php
    $currentUser = class_exists('Auth') ? Auth::currentUser() : null;
    $registeredControllers = class_exists('Auth') ? Auth::getRegisteredControllers() : [];
    $activeController = (string) ($_GET['controller'] ?? '');
    ?>
    <header class="header">
        <div class="container header-bar">
            <h1 class="logo">🏋️ Gimnasio MVC</h1>
            <?php if ($currentUser !== null): ?>
                <nav class="nav">
                    <?php foreach (Role::AVAILABLE_MODULES as $moduleKey => $moduleLabel): ?>
                        <?php if (isset($registeredControllers[$moduleKey]) && Auth::canAccess($currentUser, $moduleKey)): ?>
                            <a href="/index.php?controller=<?php echo htmlspecialchars($moduleKey, ENT_QUOTES, 'UTF-8'); ?>&amp;action=index"
                               class="nav-link<?php if ($activeController === $moduleKey): ?> active<?php endif; ?>">
                                <?php echo htmlspecialchars($moduleLabel, ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </nav>
                <div class="user-bar">
                    <div class="user-info">
                        <span><?php echo htmlspecialchars((string) $currentUser['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="user-role-tag"><?php echo htmlspecialchars((string) $currentUser['role_name'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <a href="/index.php?controller=auth&amp;action=logout" class="btn btn-sm btn-secondary">Cerrar sesión</a>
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
                    'deleted' => 'Registro eliminado exitosamente',
                    'logged_out' => 'Sesión cerrada exitosamente',
                    'assigned' => 'Casillero asignado exitosamente',
                    'released' => 'Casillero liberado exitosamente',
                ];
                $successText = $messages[(string) $_GET['success']] ?? 'Operación exitosa';
                echo htmlspecialchars($successText, ENT_QUOTES, 'UTF-8');
                ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error">
                <?php
                $messages = [
                    'not_found' => 'Registro no encontrado',
                    'delete_failed' => 'Error al eliminar el registro',
                    'auth_required' => 'Debe iniciar sesión para acceder al sistema',
                    'session_inactive' => 'Su sesión expiró porque el usuario o su rol fue desactivado',
                    'forbidden' => 'No tiene permisos para acceder al módulo solicitado',
                    'cannot_delete_self' => 'No puede eliminar su propio usuario con sesión activa',
                    'last_admin_protected' => 'Debe existir al menos un usuario Administrador activo en el sistema',
                    'admin_role_protected' => 'El rol Administrador del sistema no puede ser eliminado ni desactivado',
                    'role_has_users' => 'No se puede eliminar un rol que tiene usuarios asignados',
                    'service_has_requests' => 'No se puede eliminar un servicio con contrataciones registradas. Cámbielo a No disponible.',
                    'service_unavailable' => 'El servicio seleccionado no está disponible para nuevas contrataciones.',
                    'locker_unavailable' => 'El casillero no está disponible',
                    'locker_occupied' => 'El casillero está ocupado. Libérelo primero',
                    'release_failed' => 'El casillero ya estaba libre o no se pudo liberar',
                ];
                $errorText = $messages[(string) $_GET['error']] ?? 'Ha ocurrido un error';
                echo htmlspecialchars($errorText, ENT_QUOTES, 'UTF-8');
                ?>
            </div>
        <?php endif; ?>




