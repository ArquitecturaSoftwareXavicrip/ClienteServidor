<?php
/**
 * Vista: Ejercicios de una Rutina (CLIENTE)
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2><?php echo htmlspecialchars($routine['name']); ?></h2>
<p><?php echo htmlspecialchars($routine['goal'] . ' · ' . ucfirst($routine['level']) . ' · ' . ($routine['member_name'] ?? 'General')); ?></p>

<div class="actions">
    <a href="/index.php?controller=routine&action=index" class="btn btn-secondary">Volver</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>Ejercicio</th>
            <th>Series</th>
            <th>Repeticiones</th>
            <th>Descanso (s)</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($exercises)): ?>
            <tr>
                <td colspan="5" class="text-center">La rutina no tiene ejercicios</td>
            </tr>
        <?php else: ?>
            <?php foreach ($exercises as $exercise): ?>
                <tr>
                    <td><?php echo htmlspecialchars($exercise['name']); ?></td>
                    <td><?php echo htmlspecialchars($exercise['sets']); ?></td>
                    <td><?php echo htmlspecialchars($exercise['reps']); ?></td>
                    <td><?php echo htmlspecialchars($exercise['rest_seconds']); ?></td>
                    <td>
                        <form method="POST" action="/index.php?controller=routine&action=deleteExercise">
                            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION['csrf']); ?>">
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($routine['id']); ?>">
                            <input type="hidden" name="exercise_id" value="<?php echo htmlspecialchars($exercise['id']); ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Quitar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<h3>Agregar ejercicio</h3>

<form method="POST" action="/index.php?controller=routine&action=addExercise" class="form">
    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION['csrf']); ?>">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars($routine['id']); ?>">
    <span class="error-message"><?php echo htmlspecialchars(implode('. ', $errors)); ?></span>

    <div class="form-group">
        <label for="name">Ejercicio *</label>
        <input type="text" id="name" name="name" required maxlength="100">
    </div>
    <div class="form-group">
        <label for="sets">Series *</label>
        <input type="number" id="sets" name="sets" required min="1" max="20" value="3">
    </div>
    <div class="form-group">
        <label for="reps">Repeticiones *</label>
        <input type="number" id="reps" name="reps" required min="1" max="200" value="10">
    </div>
    <div class="form-group">
        <label for="rest_seconds">Descanso en segundos *</label>
        <input type="number" id="rest_seconds" name="rest_seconds" required min="0" max="600" value="60">
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Agregar</button>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
