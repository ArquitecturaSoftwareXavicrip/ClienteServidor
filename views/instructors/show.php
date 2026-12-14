<?php
require __DIR__ . '/../layouts/header.php';
?>

<h2>Detalle de Instructor</h2>

<section class="detail-card">
    <dl class="detail-grid">
        <dt>Nombre</dt>
        <dd><?php echo Security::e($instructor['name']); ?></dd>

        <dt>Email</dt>
        <dd><?php echo Security::e($instructor['email']); ?></dd>

        <dt>Teléfono</dt>
        <dd><?php echo Security::e($instructor['phone'] ?? '-'); ?></dd>

        <dt>Especialización</dt>
        <dd><?php echo Security::e($instructor['specialization'] ?? '-'); ?></dd>

        <dt>Fecha de Contratación</dt>
        <dd><?php echo Security::e($instructor['hire_date']); ?></dd>

        <dt>Estado</dt>
        <dd>
            <span class="badge <?php echo $instructor['status'] === 'active' ? 'badge-success' : 'badge-warning'; ?>">
                <?php echo Security::e($instructor['status'] === 'active' ? 'Activo' : 'Inactivo'); ?>
            </span>
        </dd>

        <dt>Cuenta de Usuario Vinculada</dt>
        <dd><?php echo Security::e($instructor['linked_user_email'] ?? 'Sin cuenta vinculada'); ?></dd>
    </dl>

    <div class="form-actions">
        <?php if (Auth::can('instructor', 'edit')): ?>
            <a href="/index.php?controller=instructor&amp;action=edit&amp;id=<?php echo Security::e($instructor['id']); ?>"
               class="btn btn-primary">Editar instructor</a>
        <?php endif; ?>
        <a href="/index.php?controller=instructor&amp;action=index" class="btn btn-secondary">Volver al listado</a>
    </div>
</section>

<h3>Clases Asignadas</h3>
<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Clase</th>
                <th>Horario</th>
                <th>Días</th>
                <th>Capacidad</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($assignedClasses)): ?>
                <tr>
                    <td colspan="5" class="text-center">Este instructor no tiene clases asignadas</td>
                </tr>
            <?php else: ?>
                <?php foreach ($assignedClasses as $cls): ?>
                    <tr>
                        <td><?php echo Security::e($cls['id']); ?></td>
                        <td><?php echo Security::e($cls['name']); ?></td>
                        <td><?php echo Security::e(substr((string) $cls['schedule_time'], 0, 5)); ?></td>
                        <td><?php echo Security::e($cls['schedule_days']); ?></td>
                        <td><?php echo Security::e($cls['capacity']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
