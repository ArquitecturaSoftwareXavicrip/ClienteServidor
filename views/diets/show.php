<?php
/**
 * Vista: Plan semanal de una dieta y sus miembros (CLIENTE)
 */

require_once __DIR__ . '/../layouts/header.php';
$csrf = SecureController::csrf();
?>

<h2><?php echo htmlspecialchars($diet['name']); ?></h2>
<p class="muted"><?php echo htmlspecialchars($diet['goal'] . ' · meta ' . $diet['daily_calories'] . ' kcal/día'); ?></p>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endforeach; ?>

<div class="actions">
    <a href="/index.php?controller=diet&action=index" class="btn btn-secondary">Volver</a>
    <a href="/index.php?controller=diet&action=edit&id=<?php echo htmlspecialchars($diet['id']); ?>" class="btn btn-secondary">Editar</a>
    <button type="button" class="btn btn-secondary" onclick="window.print()">Imprimir</button>
    <form method="POST" action="/index.php?controller=diet&action=delete" style="display:inline"
          onsubmit="return confirm('¿Eliminar esta dieta y su plan?')">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
        <input type="hidden" name="id" value="<?php echo htmlspecialchars($diet['id']); ?>">
        <button type="submit" class="btn btn-danger">Eliminar</button>
    </form>
</div>

<table class="table diet-week">
    <thead>
        <tr>
            <th>Comida</th>
            <?php foreach ($days as $name): ?>
                <th><?php echo htmlspecialchars($name); ?></th>
            <?php endforeach; ?>
        </tr>
    </thead>
    <tbody>
        <?php foreach (DietController::MEALS as $meal => $mealName): ?>
            <tr>
                <th><?php echo htmlspecialchars($mealName); ?></th>
                <?php foreach (array_keys($days) as $day): ?>
                    <td>
                        <?php if (isset($plan[$day][$meal])): $row = $plan[$day][$meal]; ?>
                            <?php echo htmlspecialchars($row['description']); ?>
                            <?php if ($row['calories'] !== null): ?>
                                <br><small class="muted"><?php echo htmlspecialchars($row['calories']); ?> kcal</small>
                            <?php endif; ?>
                            <form method="POST" action="/index.php?controller=diet&action=removeMeal" class="plan-actions">
                                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
                                <input type="hidden" name="id" value="<?php echo htmlspecialchars($diet['id']); ?>">
                                <input type="hidden" name="meal_id" value="<?php echo htmlspecialchars($row['id']); ?>">
                                <button type="submit" class="btn btn-sm btn-danger" title="Quitar">✕</button>
                            </form>
                        <?php else: ?>
                            <span class="muted">—</span>
                        <?php endif; ?>
                    </td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        <tr>
            <th>Total</th>
            <?php foreach ($totals as $total): ?>
                <td>
                    <span class="badge <?php echo htmlspecialchars(abs($total - $diet['daily_calories']) <= $diet['daily_calories'] * 0.1 ? 'badge-success' : 'badge-warning'); ?>">
                        <?php echo htmlspecialchars($total); ?> kcal
                    </span>
                </td>
            <?php endforeach; ?>
        </tr>
    </tbody>
</table>
<p class="muted">El total se marca en verde cuando está a ±10 % de la meta diaria.</p>

<h3>Agregar o cambiar una comida</h3>
<form method="POST" action="/index.php?controller=diet&action=setMeal" class="filters">
    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars($diet['id']); ?>">
    <select name="day" aria-label="Día" required>
        <?php foreach ($days as $value => $name): ?>
            <option value="<?php echo htmlspecialchars($value); ?>" <?php echo htmlspecialchars((string) ($old['day'] ?? '') === (string) $value ? 'selected' : ''); ?>><?php echo htmlspecialchars($name); ?></option>
        <?php endforeach; ?>
    </select>
    <select name="meal" aria-label="Comida" required>
        <?php foreach (DietController::MEALS as $value => $name): ?>
            <option value="<?php echo htmlspecialchars($value); ?>" <?php echo htmlspecialchars(($old['meal'] ?? '') === $value ? 'selected' : ''); ?>><?php echo htmlspecialchars($name); ?></option>
        <?php endforeach; ?>
    </select>
    <input type="text" name="description" aria-label="Descripción" required maxlength="300" placeholder="Ej: Avena con frutas y yogur" value="<?php echo htmlspecialchars($old['description'] ?? ''); ?>">
    <input type="number" name="calories" aria-label="Calorías" min="0" max="3000" placeholder="kcal" value="<?php echo htmlspecialchars($old['calories'] ?? ''); ?>">
    <button type="submit" class="btn btn-primary">Guardar comida</button>
</form>

<form method="POST" action="/index.php?controller=diet&action=copyDay" class="filters"
      onsubmit="return confirm('Las comidas del día destino se reemplazarán. ¿Continuar?')">
    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars($diet['id']); ?>">
    <label>Copiar</label>
    <select name="from" aria-label="Día origen">
        <?php foreach ($days as $value => $name): ?>
            <option value="<?php echo htmlspecialchars($value); ?>"><?php echo htmlspecialchars($name); ?></option>
        <?php endforeach; ?>
    </select>
    <label>a</label>
    <select name="to" aria-label="Día destino">
        <?php foreach ($days as $value => $name): ?>
            <option value="<?php echo htmlspecialchars($value); ?>" <?php echo $value === 2 ? 'selected' : ''; ?>><?php echo htmlspecialchars($name); ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-secondary">Copiar día</button>
</form>

<h3>Miembros con esta dieta</h3>
<form method="POST" action="/index.php?controller=diet&action=assign" class="filters">
    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars($diet['id']); ?>">
    <select name="member_id" aria-label="Miembro" required>
        <option value="">Miembro</option>
        <?php foreach ($members as $member): ?>
            <option value="<?php echo htmlspecialchars($member['id']); ?>" <?php echo htmlspecialchars((string) ($old['member_id'] ?? '') === (string) $member['id'] ? 'selected' : ''); ?>><?php echo htmlspecialchars($member['name']); ?></option>
        <?php endforeach; ?>
    </select>
    <input type="date" name="start_date" aria-label="Inicio" required value="<?php echo htmlspecialchars(DietController::isDate($old['start_date'] ?? null) ? $old['start_date'] : date('Y-m-d')); ?>">
    <input type="date" name="end_date" aria-label="Fin" required value="<?php echo htmlspecialchars(DietController::isDate($old['end_date'] ?? null) ? $old['end_date'] : date('Y-m-d', strtotime('+4 weeks'))); ?>">
    <button type="submit" class="btn btn-primary">Asignar</button>
</form>

<table class="table">
    <thead><tr><th>Miembro</th><th>Inicio</th><th>Fin</th><th>Estado</th><th>Acciones</th></tr></thead>
    <tbody>
        <?php if (empty($assignments)): ?>
            <tr><td colspan="5" class="text-center">Esta dieta aún no está asignada</td></tr>
        <?php endif; ?>
        <?php foreach ($assignments as $assignment): ?>
            <tr>
                <td><?php echo htmlspecialchars($assignment['member_name']); ?></td>
                <td><?php echo htmlspecialchars($assignment['start_date']); ?></td>
                <td><?php echo htmlspecialchars($assignment['end_date']); ?></td>
                <td><span class="badge <?php echo htmlspecialchars($assignment['is_current'] ? 'badge-success' : 'badge-warning'); ?>"><?php echo htmlspecialchars($assignment['is_current'] ? 'Vigente' : 'No vigente'); ?></span></td>
                <td>
                    <form method="POST" action="/index.php?controller=diet&action=unassign"
                          onsubmit="return confirm('¿Quitar esta asignación?')">
                        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($diet['id']); ?>">
                        <input type="hidden" name="assignment_id" value="<?php echo htmlspecialchars($assignment['id']); ?>">
                        <button type="submit" class="btn btn-sm btn-danger">Quitar</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
