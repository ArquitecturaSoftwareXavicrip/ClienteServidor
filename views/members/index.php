<?php
require __DIR__ . '/../layouts/header.php';
$canCreate = Auth::can('member', 'create');
$canEdit = Auth::can('member', 'edit');
$canDelete = Auth::can('member', 'delete');
?>

<h2>Gestión de Miembros</h2>

<?php if ($canCreate): ?>
    <div class="actions">
        <a href="/index.php?controller=member&amp;action=create" class="btn btn-primary">+ Nuevo Miembro</a>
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
                <th>Fecha Inscripción</th>
                <th>Estado</th>
                <th>Cobertura Hasta</th>
                <?php if ($canEdit || $canDelete): ?>
                    <th>Acciones</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($members)): ?>
                <tr>
                    <td colspan="<?php echo ($canEdit || $canDelete) ? '8' : '7'; ?>" class="text-center">
                        No hay miembros registrados
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($members as $member): ?>
                    <tr>
                        <td><?php echo Security::e($member['id']); ?></td>
                        <td><?php echo Security::e($member['name']); ?></td>
                        <td><?php echo Security::e($member['email']); ?></td>
                        <td><?php echo Security::e($member['phone'] ?? '-'); ?></td>
                        <td><?php echo Security::e($member['registration_date']); ?></td>
                        <td>
                            <span class="badge <?php echo $member['status'] === 'active' ? 'badge-success' : 'badge-warning'; ?>">
                                <?php echo Security::e($member['status']); ?>
                            </span>
                        </td>
                        <td><?php echo Security::e($member['latest_coverage_end'] ?? 'Sin pagos'); ?></td>
                        <?php if ($canEdit || $canDelete): ?>
                            <td class="actions-cell">
                                <?php if ($canEdit): ?>
                                    <a href="/index.php?controller=member&amp;action=edit&amp;id=<?php echo Security::e($member['id']); ?>"
                                       class="btn btn-sm btn-secondary">Editar</a>
                                <?php endif; ?>
                                <?php if ($canDelete): ?>
                                    <form method="POST"
                                          action="/index.php?controller=member&amp;action=delete"
                                          class="inline-form"
                                          data-confirm="¿Está seguro de eliminar este miembro?">
                                        <?php echo Security::csrfField(); ?>
                                        <input type="hidden" name="id" value="<?php echo Security::e($member['id']); ?>">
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
