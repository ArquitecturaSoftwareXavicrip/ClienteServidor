<?php
/**
 * Vista: Detalle de un Plan de Alimentación
 *
 * CLIENTE: Presenta la ficha del plan y el cuadro semanal ya calculado por el SERVIDOR
 * ($grid por día y tipo de comida, y $dayTotals con el total de calorías de cada día).
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Plan: <?php echo htmlspecialchars((string) $plan['name'], ENT_QUOTES, 'UTF-8'); ?></h2>

<div class="actions-inline">
    <a href="/index.php?controller=diet&action=index" class="btn btn-secondary">⬅️ Volver a Alimentación</a>
    <a href="/index.php?controller=diet&action=createMeal&plan_id=<?php echo htmlspecialchars((string) $plan['id'], ENT_QUOTES, 'UTF-8'); ?>"
       class="btn btn-primary">➕ Agregar Comida</a>
    <a href="/index.php?controller=diet&action=edit&id=<?php echo htmlspecialchars((string) $plan['id'], ENT_QUOTES, 'UTF-8'); ?>"
       class="btn btn-secondary">Editar Plan</a>
    <form method="POST" action="/index.php?controller=diet&action=delete" class="inline-form">
        <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $plan['id'], ENT_QUOTES, 'UTF-8'); ?>">
        <button type="submit" class="btn btn-danger"
                onclick="return confirm('¿Está seguro de eliminar este plan y todas sus comidas?')">Eliminar Plan</button>
    </form>
</div>

<section class="routine-summary">
    <h3>Información General</h3>
    <div class="detail-grid">
        <div class="detail-item">
            <strong>Objetivo</strong>
            <span><?php echo htmlspecialchars((string) $plan['goal'], ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <div class="detail-item">
            <strong>Meta diaria</strong>
            <span><?php echo htmlspecialchars((string) $plan['daily_calories'] . ' kcal', ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <div class="detail-item">
            <strong>Miembro asignado</strong>
            <span>
                <?php if (!empty($plan['member_name'])): ?>
                    <?php echo htmlspecialchars((string) $plan['member_name'], ENT_QUOTES, 'UTF-8'); ?>
                <?php else: ?>
                    General
                <?php endif; ?>
            </span>
        </div>
        <div class="detail-item">
            <strong>Estado</strong>
            <span class="badge <?php if (($plan['status'] ?? '') === 'active'): ?>badge-success<?php else: ?>badge-warning<?php endif; ?>">
                <?php echo htmlspecialchars(DietPlan::STATUSES[$plan['status']] ?? (string) $plan['status'], ENT_QUOTES, 'UTF-8'); ?>
            </span>
        </div>
        <div class="detail-item">
            <strong>Comidas registradas</strong>
            <span><?php echo htmlspecialchars((string) count($meals), ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
    </div>
    <?php if (!empty($plan['description'])): ?>
        <p><strong>Descripción:</strong> <?php echo htmlspecialchars((string) $plan['description'], ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>
</section>

<h3>Dieta semanal</h3>

<?php if (empty($meals)): ?>
    <div class="empty-state">
        <p>Este plan aún no tiene comidas. Agregue la primera desde el botón o desde cualquier casilla del cuadro.</p>
    </div>
<?php endif; ?>

<!-- CLIENTE: Cuadro semanal (filas = días, columnas = momentos del día) -->
<div class="table-scroll">
    <table class="table diet-grid">
        <thead>
            <tr>
                <th>Día</th>
                <?php foreach (DietMeal::MEAL_TYPES as $mealType): ?>
                    <th><?php echo htmlspecialchars($mealType, ENT_QUOTES, 'UTF-8'); ?></th>
                <?php endforeach; ?>
                <th>Total del día</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach (DietMeal::DAYS as $day): ?>
                <tr>
                    <th><?php echo htmlspecialchars($day, ENT_QUOTES, 'UTF-8'); ?></th>
                    <?php foreach (DietMeal::MEAL_TYPES as $mealType): ?>
                        <?php $cell = $grid[$day][$mealType]; ?>
                        <td class="meal-cell">
                            <?php if ($cell !== null): ?>
                                <?php echo htmlspecialchars((string) $cell['description'], ENT_QUOTES, 'UTF-8'); ?>
                                <?php if ($cell['calories'] !== null): ?>
                                    <span class="meal-kcal"><?php echo htmlspecialchars((string) $cell['calories'] . ' kcal', ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php endif; ?>
                                <?php if (!empty($cell['notes'])): ?>
                                    <span class="meal-kcal"><?php echo htmlspecialchars((string) $cell['notes'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php endif; ?>
                                <div class="meal-actions">
                                    <a href="/index.php?controller=diet&action=editMeal&id=<?php echo htmlspecialchars((string) $cell['id'], ENT_QUOTES, 'UTF-8'); ?>"
                                       class="btn btn-sm btn-secondary">Editar</a>
                                    <form method="POST" action="/index.php?controller=diet&action=deleteMeal" class="inline-form">
                                        <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $cell['id'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <button type="submit" class="btn btn-sm btn-danger"
                                                onclick="return confirm('¿Está seguro de eliminar esta comida?')">Eliminar</button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <a class="meal-empty"
                                   href="/index.php?controller=diet&action=createMeal&plan_id=<?php echo htmlspecialchars((string) $plan['id'], ENT_QUOTES, 'UTF-8'); ?>&day=<?php echo htmlspecialchars(urlencode($day), ENT_QUOTES, 'UTF-8'); ?>&meal_type=<?php echo htmlspecialchars(urlencode($mealType), ENT_QUOTES, 'UTF-8'); ?>">➕ Agregar</a>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td>
                        <span class="<?php if ($dayTotals[$day] > (int) $plan['daily_calories']): ?>kcal-over<?php endif; ?>">
                            <?php echo htmlspecialchars((string) $dayTotals[$day], ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                        / <?php echo htmlspecialchars((string) $plan['daily_calories'] . ' kcal', ENT_QUOTES, 'UTF-8'); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
