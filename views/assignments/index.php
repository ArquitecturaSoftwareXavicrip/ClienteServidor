<?php
/**
 * Vista: Miembros asignados a una rutina (CLIENTE)
 */

require_once __DIR__ . '/../layouts/header.php';

$selected = is_array($old['member_ids'] ?? null) ? $old['member_ids'] : [];
?>

<h2><?php echo htmlspecialchars('Asignar: ' . $routine['name']); ?></h2>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endforeach; ?>

<form method="POST" action="/index.php?controller=assignment&action=store" class="form">
    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
    <input type="hidden" name="routine_id" value="<?php echo htmlspecialchars($routine['id']); ?>">
    <div class="form-group">
        <label for="member_ids">Miembros activos * (Ctrl o Cmd para elegir varios)</label>
        <select id="member_ids" name="member_ids[]" multiple required size="6">
            <?php foreach ($members as $member): ?>
                <option value="<?php echo htmlspecialchars($member['id']); ?>" <?php echo htmlspecialchars(in_array((string) $member['id'], $selected, true) ? 'selected' : ''); ?>><?php echo htmlspecialchars($member['name']); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label for="start_date">Inicio *</label>
        <input type="date" id="start_date" name="start_date" required value="<?php echo htmlspecialchars(AssignmentController::isDate($old['start_date'] ?? null) ? $old['start_date'] : date('Y-m-d')); ?>">
    </div>
    <div class="form-group">
        <label for="end_date">Fin *</label>
        <input type="date" id="end_date" name="end_date" required value="<?php echo htmlspecialchars(AssignmentController::isDate($old['end_date'] ?? null) ? $old['end_date'] : date('Y-m-d', strtotime('+4 weeks'))); ?>">
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Asignar</button>
        <a href="/index.php?controller=routine&action=index" class="btn btn-secondary">Volver</a>
    </div>
</form>

<h3>Asignaciones</h3>

<table class="table">
    <thead>
        <tr><th>Miembro</th><th>Inicio</th><th>Fin</th><th>Acciones</th></tr>
    </thead>
    <tbody>
        <?php if (empty($assignments)): ?>
            <tr><td colspan="4" class="text-center">Esta rutina aún no está asignada</td></tr>
        <?php endif; ?>
        <?php foreach ($assignments as $assignment): ?>
            <tr>
                <td><?php echo htmlspecialchars($assignment['member_name']); ?></td>
                <td><?php echo htmlspecialchars($assignment['start_date']); ?></td>
                <td><?php echo htmlspecialchars($assignment['end_date']); ?></td>
                <td>
                    <form method="POST" action="/index.php?controller=assignment&action=delete"
                          onsubmit="return confirm('¿Quitar la asignación y sus entrenamientos registrados?')">
                        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
                        <input type="hidden" name="routine_id" value="<?php echo htmlspecialchars($routine['id']); ?>">
                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($assignment['id']); ?>">
                        <button type="submit" class="btn btn-sm btn-danger">Quitar</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
