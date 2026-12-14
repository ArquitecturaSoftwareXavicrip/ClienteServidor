<?php
/**
 * Vista: Casilleros y alquileres (CLIENTE)
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Gestión de Casilleros</h2>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endforeach; ?>

<div class="actions">
    <a href="/index.php?controller=locker&action=create" class="btn btn-primary">➕ Nuevo Casillero</a>
</div>

<h3>Alquilar casillero</h3>
<?php if (empty($available)): ?>
    <p class="muted">No hay casilleros libres.</p>
<?php else: ?>
    <form method="POST" action="/index.php?controller=locker&action=rent" class="filters">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
        <select name="locker_id" aria-label="Casillero" required>
            <option value="">Casillero libre</option>
            <?php foreach ($available as $option): ?>
                <option value="<?php echo htmlspecialchars($option['id']); ?>" <?php echo htmlspecialchars((string) ($old['locker_id'] ?? '') === (string) $option['id'] ? 'selected' : ''); ?>>
                    <?php echo htmlspecialchars($option['code'] . ' · ' . LockerController::ZONES[$option['zone']] . ' · ' . LockerController::SIZES[$option['size']] . ' · $' . number_format((float) $option['monthly_price'], 2) . '/mes'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="member_id" aria-label="Miembro" required>
            <option value="">Miembro</option>
            <?php foreach ($members as $member): ?>
                <option value="<?php echo htmlspecialchars($member['id']); ?>" <?php echo htmlspecialchars((string) ($old['member_id'] ?? '') === (string) $member['id'] ? 'selected' : ''); ?>><?php echo htmlspecialchars($member['name']); ?></option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="start_date" aria-label="Inicio" required value="<?php echo htmlspecialchars(LockerController::isDate($old['start_date'] ?? null) ? $old['start_date'] : date('Y-m-d')); ?>">
        <input type="date" name="end_date" aria-label="Fin" required value="<?php echo htmlspecialchars(LockerController::isDate($old['end_date'] ?? null) ? $old['end_date'] : date('Y-m-d', strtotime('+1 month'))); ?>">
        <button type="submit" class="btn btn-primary">Alquilar</button>
    </form>
<?php endif; ?>

<table class="table">
    <thead>
        <tr><th>Código</th><th>Zona</th><th>Tamaño</th><th>Precio/mes</th><th>Estado</th><th>Ocupado por</th><th>Hasta</th><th>Acciones</th></tr>
    </thead>
    <tbody>
        <?php if (empty($lockers)): ?>
            <tr><td colspan="8" class="text-center">No hay casilleros registrados</td></tr>
        <?php endif; ?>
        <?php foreach ($lockers as $locker): ?>
            <?php
            if ($locker['rental_id']) {
                [$label, $class] = $locker['overdue'] ? ['Vencido', 'badge-warning'] : ['Ocupado', 'badge-warning'];
            } elseif ($locker['under_maintenance']) {
                [$label, $class] = ['Mantenimiento', 'badge-warning'];
            } else {
                [$label, $class] = ['Libre', 'badge-success'];
            }
            ?>
            <tr>
                <td><?php echo htmlspecialchars($locker['code']); ?></td>
                <td><?php echo htmlspecialchars(LockerController::ZONES[$locker['zone']]); ?></td>
                <td><?php echo htmlspecialchars(LockerController::SIZES[$locker['size']]); ?></td>
                <td>$<?php echo htmlspecialchars(number_format((float) $locker['monthly_price'], 2)); ?></td>
                <td><span class="badge <?php echo htmlspecialchars($class); ?>"><?php echo htmlspecialchars($label); ?></span></td>
                <td><?php echo htmlspecialchars($locker['member_name'] ?? '—'); ?></td>
                <td><?php echo htmlspecialchars($locker['end_date'] ?? '—'); ?></td>
                <td class="actions-cell">
                    <?php if ($locker['rental_id']): ?>
                        <form method="POST" action="/index.php?controller=locker&action=release" style="display:inline"
                              onsubmit="return confirm('¿Liberar este casillero?')">
                            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($locker['id']); ?>">
                            <button type="submit" class="btn btn-sm btn-primary">Liberar</button>
                        </form>
                    <?php endif; ?>
                    <a href="/index.php?controller=locker&action=edit&id=<?php echo htmlspecialchars($locker['id']); ?>" class="btn btn-sm btn-secondary">Editar</a>
                    <form method="POST" action="/index.php?controller=locker&action=delete" style="display:inline"
                          onsubmit="return confirm('¿Eliminar este casillero?')">
                        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($locker['id']); ?>">
                        <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<h3>Últimos alquileres terminados</h3>
<table class="table">
    <thead><tr><th>Casillero</th><th>Miembro</th><th>Inicio</th><th>Fin pactado</th><th>Liberado</th></tr></thead>
    <tbody>
        <?php if (empty($history)): ?>
            <tr><td colspan="5" class="text-center">Sin historial</td></tr>
        <?php endif; ?>
        <?php foreach ($history as $row): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['code']); ?></td>
                <td><?php echo htmlspecialchars($row['member_name']); ?></td>
                <td><?php echo htmlspecialchars($row['start_date']); ?></td>
                <td><?php echo htmlspecialchars($row['end_date']); ?></td>
                <td><?php echo htmlspecialchars($row['released_at']); ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
