<?php
/**
 * Vista parcial: Formulario de Plan de Dieta (usado por create.php y edit.php)
 *
 * CLIENTE: Captura los datos del plan y la grilla semanal de comidas.
 * No valida ni calcula nada: todo se envía al SERVIDOR mediante POST,
 * que valida y devuelve los errores si los hay.
 *
 * Variables preparadas por el SERVIDOR (DietController):
 *   $form, $formMeals, $errors, $members, $goals, $days, $mealTypes, $csrfToken
 */
?>
    <!-- CLIENTE: Token CSRF generado por el SERVIDOR (protege contra envíos desde otros sitios) -->
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">

    <?php if (isset($errors['meals'])): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($errors['meals']); ?></div>
    <?php endif; ?>

    <div class="form-row">
        <div class="form-group">
            <label for="member_id">Miembro *</label>
            <select id="member_id" name="member_id" required
                    class="<?php echo htmlspecialchars(isset($errors['member_id']) ? 'error' : ''); ?>">
                <option value="">Seleccione un miembro</option>
                <?php foreach ($members as $member): ?>
                    <option value="<?php echo htmlspecialchars((string) $member['id']); ?>"
                            <?php echo htmlspecialchars((string) $form['member_id'] === (string) $member['id'] ? 'selected' : ''); ?>>
                        <?php echo htmlspecialchars($member['name'] . ' - ' . $member['email']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['member_id'])): ?>
                <span class="error-message"><?php echo htmlspecialchars($errors['member_id']); ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="name">Nombre del plan *</label>
            <input type="text" id="name" name="name" required maxlength="100"
                   value="<?php echo htmlspecialchars($form['name']); ?>"
                   class="<?php echo htmlspecialchars(isset($errors['name']) ? 'error' : ''); ?>">
            <?php if (isset($errors['name'])): ?>
                <span class="error-message"><?php echo htmlspecialchars($errors['name']); ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="goal">Objetivo *</label>
            <select id="goal" name="goal" required
                    class="<?php echo htmlspecialchars(isset($errors['goal']) ? 'error' : ''); ?>">
                <?php foreach ($goals as $goalKey => $goalLabel): ?>
                    <option value="<?php echo htmlspecialchars($goalKey); ?>"
                            <?php echo htmlspecialchars($form['goal'] === $goalKey ? 'selected' : ''); ?>>
                        <?php echo htmlspecialchars($goalLabel); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['goal'])): ?>
                <span class="error-message"><?php echo htmlspecialchars($errors['goal']); ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="week_start_date">Inicio de la semana (lunes) *</label>
            <input type="date" id="week_start_date" name="week_start_date" required
                   value="<?php echo htmlspecialchars($form['week_start_date']); ?>"
                   class="<?php echo htmlspecialchars(isset($errors['week_start_date']) ? 'error' : ''); ?>">
            <?php if (isset($errors['week_start_date'])): ?>
                <span class="error-message"><?php echo htmlspecialchars($errors['week_start_date']); ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="daily_calories">Calorías diarias objetivo (kcal) *</label>
            <input type="number" id="daily_calories" name="daily_calories" required min="1" max="10000" step="1"
                   value="<?php echo htmlspecialchars($form['daily_calories']); ?>"
                   class="<?php echo htmlspecialchars(isset($errors['daily_calories']) ? 'error' : ''); ?>">
            <?php if (isset($errors['daily_calories'])): ?>
                <span class="error-message"><?php echo htmlspecialchars($errors['daily_calories']); ?></span>
            <?php endif; ?>
        </div>
    </div>

    <div class="form-group">
        <label for="notes">Notas</label>
        <textarea id="notes" name="notes" rows="2" maxlength="1000"
                  class="<?php echo htmlspecialchars(isset($errors['notes']) ? 'error' : ''); ?>"><?php echo htmlspecialchars($form['notes']); ?></textarea>
        <?php if (isset($errors['notes'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['notes']); ?></span>
        <?php endif; ?>
    </div>

    <!-- CLIENTE: Grilla semanal (7 días x tipos de comida). Las casillas vacías se ignoran en el SERVIDOR -->
    <h3>Comidas de la semana</h3>
    <p class="help-text">Escriba la descripción y las calorías aproximadas. Deje vacías las casillas sin comida.</p>
    <div class="diet-grid-wrapper">
        <table class="table diet-grid">
            <thead>
                <tr>
                    <th>Comida</th>
                    <?php foreach ($days as $dayLabel): ?>
                        <th><?php echo htmlspecialchars($dayLabel); ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($mealTypes as $typeKey => $typeLabel): ?>
                    <tr>
                        <th scope="row"><?php echo htmlspecialchars($typeLabel); ?></th>
                        <?php foreach ($days as $dayKey => $dayLabel): ?>
                            <?php
                            $cell = $formMeals[$dayKey][$typeKey] ?? ['description' => '', 'calories' => ''];
                            $cellError = $errors['meals.' . $dayKey . '.' . $typeKey] ?? null;
                            $fieldName = 'meals[' . $dayKey . '][' . $typeKey . ']';
                            ?>
                            <td class="form-group <?php echo htmlspecialchars($cellError !== null ? 'cell-error' : ''); ?>">
                                <textarea name="<?php echo htmlspecialchars($fieldName . '[description]'); ?>" rows="2"
                                          maxlength="255" placeholder="Descripción"
                                          aria-label="<?php echo htmlspecialchars($typeLabel . ' del ' . $dayLabel); ?>"
                                          class="<?php echo htmlspecialchars($cellError !== null ? 'error' : ''); ?>"><?php echo htmlspecialchars($cell['description']); ?></textarea>
                                <input type="number" name="<?php echo htmlspecialchars($fieldName . '[calories]'); ?>"
                                       min="0" max="5000" step="1" placeholder="kcal"
                                       aria-label="<?php echo htmlspecialchars('Calorías ' . $typeLabel . ' del ' . $dayLabel); ?>"
                                       value="<?php echo htmlspecialchars($cell['calories']); ?>"
                                       class="<?php echo htmlspecialchars($cellError !== null ? 'error' : ''); ?>">
                                <?php if ($cellError !== null): ?>
                                    <span class="error-message"><?php echo htmlspecialchars($cellError); ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
