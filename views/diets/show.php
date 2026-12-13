<?php
/**
 * Vista: Detalle de Plan de Dieta - Vista Semanal
 *
 * CLIENTE: Muestra la tabla de 7 días x tipos de comida.
 * Los totales y el estado frente a la meta los calcula el SERVIDOR
 * (DietController::buildCalorieSummary); aquí solo se presentan.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2><?php echo htmlspecialchars($plan['name']); ?></h2>

<!-- CLIENTE: Datos generales del plan recibidos del SERVIDOR -->
<div class="diet-summary">
    <div><strong>Miembro:</strong> <?php echo htmlspecialchars($plan['member_name'] . ' (' . $plan['member_email'] . ')'); ?></div>
    <div><strong>Objetivo:</strong> <?php echo htmlspecialchars($goals[$plan['goal']] ?? $plan['goal']); ?></div>
    <div><strong>Semana:</strong> <?php echo htmlspecialchars($weekDates['monday'] . ' al ' . $weekDates['sunday'] . ' (inicio ' . $plan['week_start_date'] . ')'); ?></div>
    <div><strong>Meta diaria:</strong> <?php echo htmlspecialchars(number_format((int) $plan['daily_calories']) . ' kcal'); ?></div>
    <div><strong>Total semanal:</strong> <?php echo htmlspecialchars(number_format($summary['week_total']) . ' / ' . number_format($summary['week_target']) . ' kcal'); ?></div>
    <div><strong>Promedio por día con comidas:</strong> <?php echo htmlspecialchars(number_format($summary['average']) . ' kcal'); ?></div>
    <?php if (!empty($plan['notes'])): ?>
        <div class="diet-notes"><strong>Notas:</strong> <?php echo nl2br(htmlspecialchars($plan['notes'])); ?></div>
    <?php endif; ?>
</div>

<div class="actions">
    <a href="/index.php?controller=diet&action=edit&id=<?php echo htmlspecialchars((string) $plan['id']); ?>" class="btn btn-secondary">Editar</a>
    <a href="/index.php?controller=diet&action=index" class="btn btn-secondary">Volver a la lista</a>
    <!-- CLIENTE: Eliminar se envía por POST con token CSRF -->
    <form method="POST" action="/index.php?controller=diet&action=delete" class="inline-form"
          onsubmit="return confirm('¿Está seguro de eliminar este plan de dieta?');">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
        <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $plan['id']); ?>">
        <button type="submit" class="btn btn-danger">Eliminar</button>
    </form>
</div>

<!-- CLIENTE: Tabla semanal (7 días x tipos de comida) generada por el SERVIDOR -->
<div class="diet-grid-wrapper">
    <table class="table diet-week">
        <thead>
            <tr>
                <th>Comida</th>
                <?php foreach ($days as $dayKey => $dayLabel): ?>
                    <th><?php echo htmlspecialchars($dayLabel); ?><br><small><?php echo htmlspecialchars($weekDates[$dayKey]); ?></small></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($mealTypes as $typeKey => $typeLabel): ?>
                <tr>
                    <th scope="row"><?php echo htmlspecialchars($typeLabel); ?></th>
                    <?php foreach ($days as $dayKey => $dayLabel): ?>
                        <td>
                            <?php if (isset($grid[$dayKey][$typeKey])): ?>
                                <?php echo htmlspecialchars($grid[$dayKey][$typeKey]['description']); ?>
                                <br><small class="kcal"><?php echo htmlspecialchars($grid[$dayKey][$typeKey]['calories'] . ' kcal'); ?></small>
                            <?php else: ?>
                                <span class="empty-cell">—</span>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <th scope="row">Total del día</th>
                <?php foreach ($days as $dayKey => $dayLabel): ?>
                    <td>
                        <strong><?php echo htmlspecialchars(number_format($summary['per_day'][$dayKey]['total']) . ' kcal'); ?></strong><br>
                        <span class="badge badge-<?php echo htmlspecialchars($summary['per_day'][$dayKey]['status']); ?>">
                            <?php echo htmlspecialchars($summary['per_day'][$dayKey]['label']); ?>
                        </span>
                    </td>
                <?php endforeach; ?>
            </tr>
        </tfoot>
    </table>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
