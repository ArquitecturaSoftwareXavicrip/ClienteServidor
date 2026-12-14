<?php
/**
 * Vista: Plan semanal de una rutina (CLIENTE)
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2><?php echo htmlspecialchars($routine['name']); ?></h2>
<p><?php echo htmlspecialchars($routine['goal'] . ' · ' . ucfirst($routine['level'])); ?></p>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endforeach; ?>

<div class="actions no-print">
    <a href="/index.php?controller=routine&action=index" class="btn btn-secondary">Volver</a>
    <button type="button" class="btn btn-primary" onclick="window.print()">Imprimir semana</button>
</div>

<div class="week">
    <?php foreach (Routine::DAYS as $day => $dayName): ?>
        <section class="day<?php echo htmlspecialchars(empty($plan[$day]) ? ' day-rest' : ''); ?>">
            <h3><?php echo htmlspecialchars($dayName); ?></h3>
            <?php if (empty($plan[$day])): ?>
                <p class="muted">Descanso</p>
            <?php endif; ?>
            <?php foreach ($plan[$day] ?? [] as $index => $row): ?>
                <div class="plan-item">
                    <a href="/index.php?controller=exercise&action=show&id=<?php echo htmlspecialchars($row['exercise_id']); ?>"><strong><?php echo htmlspecialchars($row['name']); ?></strong></a>
                    <span><?php echo htmlspecialchars($row['sets'] . ' × ' . $row['reps'] . ' · descanso ' . $row['rest_seconds'] . ' s'); ?></span>
                    <div class="no-print plan-actions">
                        <?php if ($index > 0): ?>
                            <form method="POST" action="/index.php?controller=routine&action=moveExercise">
                                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
                                <input type="hidden" name="id" value="<?php echo htmlspecialchars($routine['id']); ?>">
                                <input type="hidden" name="row_id" value="<?php echo htmlspecialchars($row['id']); ?>">
                                <button type="submit" class="btn btn-sm btn-secondary">Subir</button>
                            </form>
                        <?php endif; ?>
                        <form method="POST" action="/index.php?controller=routine&action=removeExercise">
                            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($routine['id']); ?>">
                            <input type="hidden" name="row_id" value="<?php echo htmlspecialchars($row['id']); ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Quitar</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endforeach; ?>
</div>

<div class="no-print">
    <h3 id="agregar">Agregar ejercicio</h3>
    <form method="GET" action="/index.php#agregar" class="filters">
        <input type="hidden" name="controller" value="routine">
        <input type="hidden" name="action" value="show">
        <input type="hidden" name="id" value="<?php echo htmlspecialchars($routine['id']); ?>">
        <?php require __DIR__ . '/../exercises/filters.php'; ?>
    </form>

    <div class="cards">
        <?php foreach ($results as $exercise): ?>
            <form method="POST" action="/index.php?controller=routine&action=addExercise" class="card">
                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
                <input type="hidden" name="id" value="<?php echo htmlspecialchars($routine['id']); ?>">
                <input type="hidden" name="exercise_id" value="<?php echo htmlspecialchars($exercise['id']); ?>">
                <?php if ($exercise['image_1']): ?>
                    <img loading="lazy" src="<?php echo htmlspecialchars(Exercise::imageUrl($exercise['image_1'])); ?>"
                         alt="<?php echo htmlspecialchars($exercise['name']); ?>">
                <?php endif; ?>
                <strong><?php echo htmlspecialchars($exercise['name']); ?></strong>
                <label>Día
                    <select name="day">
                        <?php foreach (Routine::DAYS as $day => $dayName): ?>
                            <option value="<?php echo htmlspecialchars($day); ?>"><?php echo htmlspecialchars($dayName); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Series <input type="number" name="sets" min="1" max="20" value="3" required></label>
                <label>Repeticiones <input type="number" name="reps" min="1" max="200" value="10" required></label>
                <label>Descanso (s) <input type="number" name="rest_seconds" min="0" max="600" value="60" required></label>
                <button type="submit" class="btn btn-primary">Agregar</button>
            </form>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
