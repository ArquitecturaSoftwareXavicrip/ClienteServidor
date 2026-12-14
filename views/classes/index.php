<?php
require __DIR__ . '/../layouts/header.php';
$canCreate = Auth::can('class', 'create');
$canEdit = Auth::can('class', 'edit');
$canDelete = Auth::can('class', 'delete');
?>

<h2>Gestión de Clases</h2>

<?php if ($canCreate): ?>
    <div class="actions">
        <a href="/index.php?controller=class&amp;action=create" class="btn btn-primary">+ Nueva Clase</a>
    </div>
<?php endif; ?>

<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Instructor</th>
                <th>Horario</th>
                <th>Días</th>
                <th>Capacidad</th>
                <?php if ($canEdit || $canDelete): ?>
                    <th>Acciones</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($classes)): ?>
                <tr>
                    <td colspan="<?php echo ($canEdit || $canDelete) ? '7' : '6'; ?>" class="text-center">
                        No hay clases registradas
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($classes as $class): ?>
                    <tr>
                        <td><?php echo Security::e($class['id']); ?></td>
                        <td><?php echo Security::e($class['name']); ?></td>
                        <td>
                            <?php if (!empty($class['instructor_id'])): ?>
                                <a href="/index.php?controller=instructor&amp;action=show&amp;id=<?php echo Security::e($class['instructor_id']); ?>">
                                    <?php echo Security::e($class['instructor_record_name'] ?? $class['instructor']); ?>
                                </a>
                            <?php else: ?>
                                <?php echo Security::e($class['instructor']); ?>
                            <?php endif; ?>
                        </td>
                        <td><?php echo Security::e(substr((string) $class['schedule_time'], 0, 5)); ?></td>
                        <td><?php echo Security::e($class['schedule_days']); ?></td>
                        <td><?php echo Security::e($class['capacity']); ?></td>
                        <?php if ($canEdit || $canDelete): ?>
                            <td class="actions-cell">
                                <?php if ($canEdit): ?>
                                    <a href="/index.php?controller=class&amp;action=edit&amp;id=<?php echo Security::e($class['id']); ?>"
                                       class="btn btn-sm btn-secondary">Editar</a>
                                <?php endif; ?>
                                <?php if ($canDelete): ?>
                                    <form method="POST"
                                          action="/index.php?controller=class&amp;action=delete"
                                          class="inline-form"
                                          data-confirm="¿Está seguro de eliminar esta clase?">
                                        <?php echo Security::csrfField(); ?>
                                        <input type="hidden" name="id" value="<?php echo Security::e($class['id']); ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
