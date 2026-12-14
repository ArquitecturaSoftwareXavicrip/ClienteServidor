<?php
/**
 * Vista: Registro de entrenamientos y progreso de un miembro (CLIENTE)
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Entrenamientos</h2>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endforeach; ?>

<form method="GET" action="/index.php" class="filters">
    <input type="hidden" name="controller" value="workout">
    <input type="hidden" name="action" value="index">
    <select name="member_id" aria-label="Miembro" required>
        <option value="">Seleccione un miembro</option>
        <?php foreach ($members as $option): ?>
            <option value="<?php echo htmlspecialchars($option['id']); ?>" <?php echo htmlspecialchars($member && $member['id'] === $option['id'] ? 'selected' : ''); ?>><?php echo htmlspecialchars($option['name']); ?></option>
        <?php endforeach; ?>
    </select>
    <input type="date" name="date" aria-label="Fecha" max="<?php echo htmlspecialchars($today); ?>" value="<?php echo htmlspecialchars($date); ?>">
    <button type="submit" class="btn btn-primary">Ver</button>
</form>

<?php if ($member && !$assignment): ?>
    <p>No tiene una rutina asignada en esa fecha.</p>
<?php elseif ($member): ?>
    <h3><?php echo htmlspecialchars($assignment['routine_name'] . ' · ' . $date); ?></h3>
    <form method="POST" action="/index.php?controller=workout&action=store">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
        <input type="hidden" name="member_id" value="<?php echo htmlspecialchars($member['id']); ?>">
        <input type="hidden" name="date" value="<?php echo htmlspecialchars($date); ?>">
        <table class="table">
            <thead>
                <tr><th>Ejercicio</th><th>Series (vacío = omitido)</th><th>Repeticiones</th><th>Peso (kg)</th></tr>
            </thead>
            <tbody>
                <?php foreach ($planned as $exerciseId => $row): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                        <td><input type="number" min="1" max="20" name="entries[<?php echo htmlspecialchars($exerciseId); ?>][sets]" value="<?php echo htmlspecialchars($row['sets']); ?>" aria-label="Series"></td>
                        <td><input type="number" min="1" max="200" name="entries[<?php echo htmlspecialchars($exerciseId); ?>][reps]" value="<?php echo htmlspecialchars($row['reps']); ?>" aria-label="Repeticiones"></td>
                        <td><input type="number" min="0" max="500" step="0.25" name="entries[<?php echo htmlspecialchars($exerciseId); ?>][weight]" value="0" aria-label="Peso"></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="actions">
            <button type="submit" class="btn btn-primary">Registrar entrenamiento</button>
        </div>
    </form>
<?php endif; ?>

<?php if ($member): ?>
    <h3>Cumplimiento</h3>
    <table class="table">
        <thead><tr><th>Rutina</th><th>Inicio</th><th>Fin</th><th>Cumplimiento</th></tr></thead>
        <tbody>
            <?php foreach ($progress as $item): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['routine_name']); ?></td>
                    <td><?php echo htmlspecialchars($item['start_date']); ?></td>
                    <td><?php echo htmlspecialchars($item['end_date']); ?></td>
                    <td><?php echo htmlspecialchars($item['adherence'] === null ? '—' : $item['adherence'] . ' %'); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h3>Récords personales</h3>
    <table class="table">
        <thead><tr><th>Ejercicio</th><th>Peso (kg)</th><th>Fecha</th></tr></thead>
        <tbody>
            <?php foreach ($records as $record): ?>
                <tr>
                    <td><?php echo htmlspecialchars($record['name']); ?></td>
                    <td><?php echo htmlspecialchars((float) $record['weight']); ?></td>
                    <td><?php echo htmlspecialchars($record['workout_date']); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h3>Historial</h3>
    <table class="table">
        <thead><tr><th>Fecha</th><th>Ejercicios</th><th>Acciones</th></tr></thead>
        <tbody>
            <?php foreach ($workouts as $workoutId => $rows): ?>
                <tr>
                    <td><?php echo htmlspecialchars($rows[0]['workout_date']); ?></td>
                    <td>
                        <?php foreach ($rows as $row): ?>
                            <div><?php echo htmlspecialchars($row['name'] . ': ' . $row['sets'] . ' × ' . $row['reps'] . ' con ' . (float) $row['weight'] . ' kg'); ?></div>
                        <?php endforeach; ?>
                    </td>
                    <td>
                        <form method="POST" action="/index.php?controller=workout&action=delete"
                              onsubmit="return confirm('¿Eliminar este entrenamiento?')">
                            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
                            <input type="hidden" name="member_id" value="<?php echo htmlspecialchars($member['id']); ?>">
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($workoutId); ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
