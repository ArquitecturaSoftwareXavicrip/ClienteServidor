<?php
/**
 * Vista: Servicios del gimnasio y contratos de miembros (CLIENTE)
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Gestión de Servicios</h2>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endforeach; ?>

<div class="actions">
    <a href="/index.php?controller=service&action=create" class="btn btn-primary">➕ Nuevo Servicio</a>
</div>

<table class="table">
    <thead>
        <tr><th>Servicio</th><th>Descripción</th><th>Precio</th><th>Duración</th><th>Estado</th><th>Contratos vigentes</th><th>Acciones</th></tr>
    </thead>
    <tbody>
        <?php if (empty($services)): ?>
            <tr><td colspan="7" class="text-center">No hay servicios registrados</td></tr>
        <?php endif; ?>
        <?php foreach ($services as $service): ?>
            <tr>
                <td><?php echo htmlspecialchars($service['name']); ?></td>
                <td><?php echo htmlspecialchars($service['description'] ?? ''); ?></td>
                <td>$<?php echo htmlspecialchars(number_format((float) $service['price'], 2)); ?></td>
                <td><?php echo htmlspecialchars($service['duration_minutes'] ? $service['duration_minutes'] . ' min' : '—'); ?></td>
                <td>
                    <span class="badge <?php echo htmlspecialchars($service['status'] === 'active' ? 'badge-success' : 'badge-warning'); ?>">
                        <?php echo htmlspecialchars(ServiceController::STATUSES[$service['status']]); ?>
                    </span>
                </td>
                <td><?php echo htmlspecialchars($service['active_contracts']); ?></td>
                <td class="actions-cell">
                    <a href="/index.php?controller=service&action=edit&id=<?php echo htmlspecialchars($service['id']); ?>" class="btn btn-sm btn-secondary">Editar</a>
                    <form method="POST" action="/index.php?controller=service&action=delete" style="display:inline"
                          onsubmit="return confirm('¿Eliminar este servicio?')">
                        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($service['id']); ?>">
                        <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<h3>Contratar servicio</h3>

<form method="POST" action="/index.php?controller=service&action=contract" class="filters">
    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
    <select name="member_id" aria-label="Miembro" required>
        <option value="">Miembro</option>
        <?php foreach ($members as $member): ?>
            <option value="<?php echo htmlspecialchars($member['id']); ?>" <?php echo htmlspecialchars((string) ($old['member_id'] ?? '') === (string) $member['id'] ? 'selected' : ''); ?>><?php echo htmlspecialchars($member['name']); ?></option>
        <?php endforeach; ?>
    </select>
    <select name="service_id" aria-label="Servicio" required>
        <option value="">Servicio</option>
        <?php foreach ($activeServices as $option): ?>
            <option value="<?php echo htmlspecialchars($option['id']); ?>" <?php echo htmlspecialchars((string) ($old['service_id'] ?? '') === (string) $option['id'] ? 'selected' : ''); ?>><?php echo htmlspecialchars($option['name'] . ' ($' . number_format((float) $option['price'], 2) . ')'); ?></option>
        <?php endforeach; ?>
    </select>
    <input type="date" name="start_date" aria-label="Inicio" required value="<?php echo htmlspecialchars(ServiceController::isDate($old['start_date'] ?? null) ? $old['start_date'] : date('Y-m-d')); ?>">
    <input type="date" name="end_date" aria-label="Fin" required value="<?php echo htmlspecialchars(ServiceController::isDate($old['end_date'] ?? null) ? $old['end_date'] : date('Y-m-d', strtotime('+1 month'))); ?>">
    <button type="submit" class="btn btn-primary">Contratar</button>
</form>

<table class="table">
    <thead>
        <tr><th>Miembro</th><th>Servicio</th><th>Inicio</th><th>Fin</th><th>Precio</th><th>Estado</th><th>Acciones</th></tr>
    </thead>
    <tbody>
        <?php if (empty($contracts)): ?>
            <tr><td colspan="7" class="text-center">No hay servicios contratados</td></tr>
        <?php endif; ?>
        <?php foreach ($contracts as $contract): ?>
            <tr>
                <td><?php echo htmlspecialchars($contract['member_name']); ?></td>
                <td><?php echo htmlspecialchars($contract['service_name']); ?></td>
                <td><?php echo htmlspecialchars($contract['start_date']); ?></td>
                <td><?php echo htmlspecialchars($contract['end_date']); ?></td>
                <td>$<?php echo htmlspecialchars(number_format((float) $contract['price'], 2)); ?></td>
                <td>
                    <span class="badge <?php echo htmlspecialchars($contract['is_current'] ? 'badge-success' : 'badge-warning'); ?>">
                        <?php echo htmlspecialchars($contract['is_current'] ? 'Vigente' : ($contract['start_date'] > date('Y-m-d') ? 'Programado' : 'Finalizado')); ?>
                    </span>
                </td>
                <td>
                    <form method="POST" action="/index.php?controller=service&action=cancel"
                          onsubmit="return confirm('¿Anular este contrato?')">
                        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($contract['id']); ?>">
                        <button type="submit" class="btn btn-sm btn-danger">Anular</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
