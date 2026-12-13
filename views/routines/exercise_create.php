<?php
/**
 * Vista: Agregar Ejercicio a una Rutina
 *
 * CLIENTE: Formulario que captura un ejercicio y lo envía al SERVIDOR.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Agregar Ejercicio a: <?php echo htmlspecialchars((string) $routine['name'], ENT_QUOTES, 'UTF-8'); ?></h2>

<form method="POST" action="/index.php?controller=routine&action=storeExercise" class="form">
    <input type="hidden" name="routine_id"
           value="<?php echo htmlspecialchars((string) $routine['id'], ENT_QUOTES, 'UTF-8'); ?>">

    <div class="form-group">
        <label for="name">Nombre del Ejercicio *</label>
        <input type="text" id="name" name="name" maxlength="100" required
               placeholder="Ej: Sentadilla con barra"
               value="<?php echo htmlspecialchars((string) ($exercise['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
               class="<?php if (isset($errors['name'])): ?>error<?php endif; ?>">
        <?php if (isset($errors['name'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['name'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="muscle_group">Grupo Muscular *</label>
        <select id="muscle_group" name="muscle_group" required
                class="<?php if (isset($errors['muscle_group'])): ?>error<?php endif; ?>">
            <option value="">Seleccione un grupo muscular</option>
            <?php foreach (RoutineExercise::MUSCLE_GROUPS as $groupOption): ?>
                <option value="<?php echo htmlspecialchars($groupOption, ENT_QUOTES, 'UTF-8'); ?>"
                        <?php if (($exercise['muscle_group'] ?? '') === $groupOption): ?>selected<?php endif; ?>>
                    <?php echo htmlspecialchars($groupOption, ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['muscle_group'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['muscle_group'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="sets">Series *</label>
        <input type="number" id="sets" name="sets" min="1" max="50" required
               placeholder="Ej: 4"
               value="<?php echo htmlspecialchars((string) ($exercise['sets'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
               class="<?php if (isset($errors['sets'])): ?>error<?php endif; ?>">
        <?php if (isset($errors['sets'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['sets'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="reps">Repeticiones o Tiempo *</label>
        <input type="text" id="reps" name="reps" maxlength="50" required
               placeholder="Ej: 10-12 reps o 45 seg"
               value="<?php echo htmlspecialchars((string) ($exercise['reps'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
               class="<?php if (isset($errors['reps'])): ?>error<?php endif; ?>">
        <?php if (isset($errors['reps'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['reps'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="rest_seconds">Descanso entre series (segundos)</label>
        <input type="number" id="rest_seconds" name="rest_seconds" min="0" max="600"
               placeholder="Ej: 60"
               value="<?php echo htmlspecialchars((string) ($exercise['rest_seconds'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
               class="<?php if (isset($errors['rest_seconds'])): ?>error<?php endif; ?>">
        <?php if (isset($errors['rest_seconds'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['rest_seconds'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="exercise_order">Orden de Ejecución *</label>
        <input type="number" id="exercise_order" name="exercise_order" min="1" required
               value="<?php echo htmlspecialchars((string) ($exercise['exercise_order'] ?? '1'), ENT_QUOTES, 'UTF-8'); ?>"
               class="<?php if (isset($errors['exercise_order'])): ?>error<?php endif; ?>">
        <?php if (isset($errors['exercise_order'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['exercise_order'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="notes">Notas Técnicas</label>
        <textarea id="notes" name="notes" rows="3"
                  placeholder="Indicaciones de postura, ritmo o variantes"><?php echo htmlspecialchars((string) ($exercise['notes'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar Ejercicio</button>
        <a href="/index.php?controller=routine&action=show&id=<?php echo htmlspecialchars((string) $routine['id'], ENT_QUOTES, 'UTF-8'); ?>"
           class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
