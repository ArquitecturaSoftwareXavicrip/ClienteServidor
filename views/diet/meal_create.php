<?php
/**
 * Vista: Agregar Comida
 *
 * CLIENTE: Formulario que captura los datos de la comida y los envía al SERVIDOR.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Agregar Comida</h2>

<p>Plan: <strong><?php echo htmlspecialchars((string) $plan['name'], ENT_QUOTES, 'UTF-8'); ?></strong></p>

<form method="POST" action="/index.php?controller=diet&action=storeMeal" class="form">
    <input type="hidden" name="plan_id" value="<?php echo htmlspecialchars((string) $plan['id'], ENT_QUOTES, 'UTF-8'); ?>">

    <div class="form-group">
        <label for="day_of_week">Día *</label>
        <select id="day_of_week" name="day_of_week" required
                class="<?php if (isset($errors['day_of_week'])): ?>error<?php endif; ?>">
            <option value="">Seleccione un día</option>
            <?php foreach (DietMeal::DAYS as $dayOption): ?>
                <option value="<?php echo htmlspecialchars($dayOption, ENT_QUOTES, 'UTF-8'); ?>"
                        <?php if (($meal['day_of_week'] ?? '') === $dayOption): ?>selected<?php endif; ?>>
                    <?php echo htmlspecialchars($dayOption, ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['day_of_week'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['day_of_week'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="meal_type">Tipo de comida *</label>
        <select id="meal_type" name="meal_type" required
                class="<?php if (isset($errors['meal_type'])): ?>error<?php endif; ?>">
            <option value="">Seleccione un tipo</option>
            <?php foreach (DietMeal::MEAL_TYPES as $typeOption): ?>
                <option value="<?php echo htmlspecialchars($typeOption, ENT_QUOTES, 'UTF-8'); ?>"
                        <?php if (($meal['meal_type'] ?? '') === $typeOption): ?>selected<?php endif; ?>>
                    <?php echo htmlspecialchars($typeOption, ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['meal_type'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['meal_type'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="description">Alimentos *</label>
        <textarea id="description" name="description" rows="3" maxlength="500" required
                  placeholder="Ej: Avena con frutas y 2 huevos revueltos"
                  class="<?php if (isset($errors['description'])): ?>error<?php endif; ?>"><?php echo htmlspecialchars((string) ($meal['description'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
        <?php if (isset($errors['description'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['description'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="calories">Calorías (kcal)</label>
        <input type="number" id="calories" name="calories" min="0" max="5000"
               placeholder="Ej: 450"
               value="<?php echo htmlspecialchars((string) ($meal['calories'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
               class="<?php if (isset($errors['calories'])): ?>error<?php endif; ?>">
        <?php if (isset($errors['calories'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['calories'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="notes">Notas</label>
        <textarea id="notes" name="notes" rows="2"
                  placeholder="Observaciones opcionales"><?php echo htmlspecialchars((string) ($meal['notes'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="/index.php?controller=diet&action=show&id=<?php echo htmlspecialchars((string) $plan['id'], ENT_QUOTES, 'UTF-8'); ?>"
           class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
