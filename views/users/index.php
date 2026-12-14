<?php
/**
 * Vista: Usuarios, roles y bitácora de accesos (CLIENTE)
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Accesos: usuarios y roles</h2>

<div class="actions">
    <a href="/index.php?controller=user&action=create" class="btn btn-primary">➕ Nuevo Usuario</a>
</div>

<table class="table">
    <thead>
        <tr><th>Usuario</th><th>Nombre</th><th>Rol</th><th>Estado</th><th>Último ingreso</th><th>Acciones</th></tr>
    </thead>
    <tbody>
        <?php foreach ($users as $row): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['username']); ?></td>
                <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                <td><?php echo htmlspecialchars(Permissions::ROLES[$row['role']]); ?></td>
                <td>
                    <span class="badge <?php echo htmlspecialchars($row['active'] ? 'badge-success' : 'badge-warning'); ?>"><?php echo htmlspecialchars($row['active'] ? 'Activo' : 'Desactivado'); ?></span>
                    <?php if ($row['must_change_password']): ?>
                        <span class="badge badge-warning">Debe cambiar contraseña</span>
                    <?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars($row['last_login_at'] ? substr($row['last_login_at'], 0, 16) : '—'); ?></td>
                <td><a href="/index.php?controller=user&action=edit&id=<?php echo htmlspecialchars($row['id']); ?>" class="btn btn-sm btn-secondary">Editar</a></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<h3>Permisos por rol</h3>
<table class="table">
    <thead><tr><th>Rol</th><th>Puede usar</th></tr></thead>
    <tbody>
        <tr><td>Administrador</td><td>Todos los módulos, incluido Accesos</td></tr>
        <tr><td>Recepción</td><td>Miembros, Clases, Pagos, Servicios, Casilleros, Productos</td></tr>
        <tr><td>Entrenador</td><td>Rutinas, Ejercicios, Entrenamientos, Alimentación</td></tr>
    </tbody>
</table>

<h3>Bitácora de inicios de sesión (últimos 30)</h3>
<table class="table">
    <thead><tr><th>Fecha</th><th>Usuario</th><th>Resultado</th><th>Detalle</th><th>IP</th></tr></thead>
    <tbody>
        <?php if (empty($logs)): ?>
            <tr><td colspan="5" class="text-center">Sin registros</td></tr>
        <?php endif; ?>
        <?php foreach ($logs as $log): ?>
            <tr>
                <td><?php echo htmlspecialchars(substr($log['created_at'], 0, 16)); ?></td>
                <td><?php echo htmlspecialchars($log['username']); ?></td>
                <td><span class="badge <?php echo htmlspecialchars($log['success'] ? 'badge-success' : 'badge-warning'); ?>"><?php echo htmlspecialchars($log['success'] ? 'Correcto' : 'Fallido'); ?></span></td>
                <td><?php echo htmlspecialchars($log['reason'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($log['ip'] ?? ''); ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
