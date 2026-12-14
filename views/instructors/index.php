<?php
require __DIR__ . '/../layouts/header.php';
$canCreate = Auth::can('instructor', 'create');
$canEdit = Auth::can('instructor', 'edit');
$canDeactivate = Auth::can('instructor', 'deactivate');
?>

<h2>Gestión de Instructores</h2>

<?php if ($canCreate): ?>
    <div class="actions">
        <a href="/index.php?controller=instructor&amp;action=create" class="btn btn-primary">+ Nuevo Instructor</a>
    </div>
<?php endif; ?>

<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Email</th>
                <th>Teléfono</th>
                <th>Especialización</th>
                <th>Fecha Contratación</th>
                <th>Clases</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($instructors)): ?>
                <tr>
                    <td colspan="9" class="text-center">No hay instructores registrados</td>
                </tr>
            <?php else: ?>
                <?php foreach ($instructors as $instructor): ?>
                    <tr>
                        <td><?php echo Security::e($instructor['id']); ?></td>
                        <td><?php echo Security::e($instructor['name']); ?></td>
                        <td><?php echo Security::e($instructor['email']); ?></td>
                        <td><?php echo Security::e($instructor['phone'] ?? '-'); ?></td>
                        <td><?php echo Security::e($instructor['specialization'] ?? '-'); ?></td>
                        <td><?php echo Security::e($instructor['hire_date']); ?></td>
                        <td><?php echo Security::e($instructor['classes_count'] ?? 0); ?></td>
                        <td>
                            <span class="badge <?php echo $instructor['status'] === 'active' ? 'badge-success' : 'badge-warning'; ?>">
                                <?php echo Security::e($instructor['status'] === 'active' ? 'Activo' : 'Inactivo'); ?>
                            </span>
                        </td>
                        <td class="actions-cell">
                            <a href="/index.php?controller=instructor&amp;action=show&amp;id=<?php echo Security::e($instructor['id']); ?>"
                               class="btn btn-sm btn-secondary">Ver</a>
                            <?php if ($canEdit): ?>
                                <a href="/index.php?controller=instructor&amp;action=edit&amp;id=<?php echo Security::e($instructor['id']); ?>"
                                   class="btn btn-sm btn-secondary">Editar</a>
                            <?php endif; ?>
                            <?php if ($canDeactivate): ?>
                                <?php $isActive = ($instructor['status'] === 'active'); ?>
                                <form method="POST"
                                      action="/index.php?controller=instructor&amp;action=<?php echo $isActive ? 'deactivate' : 'activate'; ?>"
                                      class="inline-form"
                                      data-confirm="<?php echo Security::e($isActive ? '¿Desactivar este instructor?' : '¿Reactivar este instructor?'); ?>">
                                    <?php echo Security::csrfField(); ?>
                                    <input type="hidden" name="id" value="<?php echo Security::e($instructor['id']); ?>">
                                    <button type="submit" class="btn btn-sm <?php echo $isActive ? 'btn-danger' : 'btn-primary'; ?>">
                                        <?php echo Security::e($isActive ? 'Desactivar' : 'Activar'); ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
