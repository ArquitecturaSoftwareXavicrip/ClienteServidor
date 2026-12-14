<?php
/**
 * Vista: Detalle de una Rutina de Ejercicio
 *
 * CLIENTE: Muestra la rutina y sus ejercicios tal como los envió el SERVIDOR.
 * Agregar y quitar ejercicios se envía por POST con token CSRF; el SERVIDOR valida.
 * Variables del SERVIDOR (RoutineController): $routine, $exercises, $exerciseForm, $errors,
 * $weeklySets, $maxExercises, $csrfToken
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2><?php echo htmlspecialchars('Rutina: ' . $routine['name']); ?></h2>

<div class="crud-summary">
    <div class="crud-summary-item"><span>Miembro</span><strong><?php echo htmlspecialchars($routine['member_name']); ?></strong></div>
    <div class="crud-summary-item"><span>Nivel</span><strong><?php echo htmlspecialchars(Routine::LEVELS[$routine['level']] ?? $routine['level']); ?></strong></div>
    <div class="crud-summary-item"><span>Objetivo</span><strong><?php echo htmlspecialchars(Routine::GOALS[$routine['goal']] ?? $routine['goal']); ?></strong></div>
    <div class="crud-summary-item"><span>Días por semana</span><strong><?php echo htmlspecialchars((string) $routine['days_per_week']); ?></strong></div>
    <!-- Calculado en el SERVIDOR -->
    <div class="crud-summary-item"><span>Series por semana</span><strong><?php echo htmlspecialchars((string) $weeklySets); ?></strong></div>
</div>

<table class="table">
    <thead>
        <tr><th>#</th><th>Ejercicio</th><th>Series</th><th>Repeticiones</th><th>Descanso (s)</th><th>Acciones</th></tr>
    </thead>
    <tbody>
        <?php if (empty($exercises)): ?>
            <tr><td colspan="6" class="text-center">La rutina aún no tiene ejercicios</td></tr>
        <?php else: ?>
            <?php foreach ($exercises as $i => $exercise): ?>
                <tr>
                    <td><?php echo htmlspecialchars((string) ($i + 1)); ?></td>
                    <td><?php echo htmlspecialchars($exercise['exercise']); ?></td>
                    <td><?php echo htmlspecialchars((string) $exercise['sets']); ?></td>
                    <td><?php echo htmlspecialchars((string) $exercise['reps']); ?></td>
                    <td><?php echo htmlspecialchars((string) $exercise['rest_seconds']); ?></td>
                    <td class="actions-cell">
                        <form method="POST" action="/index.php?controller=routine&action=deleteExercise" class="inline-form"
                              onsubmit="return confirm('¿Quitar este ejercicio?');">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                            <input type="hidden" name="routine_id" value="<?php echo htmlspecialchars((string) $routine['id']); ?>">
                            <input type="hidden" name="exercise_id" value="<?php echo htmlspecialchars((string) $exercise['id']); ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Quitar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<h3><?php echo htmlspecialchars('Agregar ejercicio (máximo ' . $maxExercises . ')'); ?></h3>
<!-- CLIENTE: Envía el ejercicio al SERVIDOR por POST -->
<form method="POST" action="/index.php?controller=routine&action=addExercise" class="form form-wide">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
    <input type="hidden" name="routine_id" value="<?php echo htmlspecialchars((string) $routine['id']); ?>">
    <div class="form-row">
        <?php
        $exerciseFields = ['exercise' => 'Ejercicio *', 'sets' => 'Series *', 'reps' => 'Repeticiones *', 'rest_seconds' => 'Descanso (s) *'];
        ?>
        <?php foreach ($exerciseFields as $key => $label): ?>
            <div class="form-group">
                <label for="<?php echo htmlspecialchars($key); ?>"><?php echo htmlspecialchars($label); ?></label>
                <input type="text" id="<?php echo htmlspecialchars($key); ?>" name="<?php echo htmlspecialchars($key); ?>"
                       value="<?php echo htmlspecialchars($exerciseForm[$key]); ?>"
                       class="<?php echo htmlspecialchars(isset($errors[$key]) ? 'error' : ''); ?>">
                <?php if (isset($errors[$key])): ?>
                    <span class="error-message"><?php echo htmlspecialchars($errors[$key]); ?></span>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Agregar ejercicio</button>
        <a href="/index.php?controller=routine&action=edit&id=<?php echo htmlspecialchars((string) $routine['id']); ?>" class="btn btn-secondary">Editar rutina</a>
        <a href="/index.php?controller=routine&action=index" class="btn btn-secondary">Volver</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
