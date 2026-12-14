<?php
require __DIR__ . '/../layouts/header.php';
?>

<h2>Gestión de Usuarios y Roles</h2>

<div class="actions">
    <a href="/index.php?controller=user&amp;action=create" class="btn btn-primary">+ Nuevo Usuario</a>
</div>

<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre Completo</th>
                <th>Email</th>
                <th>Rol</th>
                <th>Estado</th>
                <th>Último Acceso</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($users)): ?>
                <tr>
                    <td colspan="7" class="text-center">No hay usuarios registrados</td>
                </tr>
            <?php else: ?>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?php echo Security::e($user['id']); ?></td>
                        <td><?php echo Security::e($user['full_name']); ?></td>
                        <td><?php echo Security::e($user['email']); ?></td>
                        <td>
                            <span class="badge badge-info">
                                <?php echo Security::e(Permissions::roleLabel((string) $user['role'])); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?php echo $user['status'] === 'active' ? 'badge-success' : 'badge-warning'; ?>">
                                <?php echo Security::e($user['status'] === 'active' ? 'Activo' : 'Inactivo'); ?>
                            </span>
                        </td>
                        <td><?php echo Security::e($user['last_login_at'] ?? 'Nunca'); ?></td>
                        <td class="actions-cell">
                            <a href="/index.php?controller=user&amp;action=edit&amp;id=<?php echo Security::e($user['id']); ?>"
                               class="btn btn-sm btn-secondary">Editar</a>
                            <form method="POST"
                                  action="/index.php?controller=user&amp;action=toggleStatus"
                                  class="inline-form"
                                  data-confirm="<?php echo Security::e($user['status'] === 'active' ? '¿Desactivar este usuario?' : '¿Activar este usuario?'); ?>">
                                <?php echo Security::csrfField(); ?>
                                <input type="hidden" name="id" value="<?php echo Security::e($user['id']); ?>">
                                <button type="submit" class="btn btn-sm <?php echo $user['status'] === 'active' ? 'btn-danger' : 'btn-primary'; ?>">
                                    <?php echo Security::e($user['status'] === 'active' ? 'Desactivar' : 'Activar'); ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
