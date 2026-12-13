<?php
/**
 * Vista: Lista de Planes de Dieta Semanal
 *
 * CLIENTE: Muestra los planes que el SERVIDOR envió después de procesar la petición
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Gestionar Alimentación - Dieta Semanal</h2>

<!-- CLIENTE: Botón que envía petición GET al SERVIDOR -->
<div class="actions">
    <a href="/index.php?controller=diet&action=create" class="btn btn-primary">➕ Nuevo Plan de Dieta</a>
</div>

<!-- CLIENTE: Tabla que muestra datos recibidos del SERVIDOR -->
<table class="table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Miembro</th>
            <th>Plan</th>
            <th>Objetivo</th>
            <th>Semana desde</th>
            <th>Meta diaria</th>
            <th>Comidas</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($plans)): ?>
            <tr>
                <td colspan="8" class="text-center">No hay planes de dieta registrados</td>
            </tr>
        <?php else: ?>
            <?php foreach ($plans as $plan): ?>
                <tr>
                    <td><?php echo htmlspecialchars((string) $plan['id']); ?></td>
                    <td><?php echo htmlspecialchars($plan['member_name']); ?></td>
                    <td><?php echo htmlspecialchars($plan['name']); ?></td>
                    <td><?php echo htmlspecialchars($goals[$plan['goal']] ?? $plan['goal']); ?></td>
                    <td><?php echo htmlspecialchars($plan['week_start_date']); ?></td>
                    <td><?php echo htmlspecialchars(number_format((int) $plan['daily_calories']) . ' kcal'); ?></td>
                    <td><?php echo htmlspecialchars((string) $plan['meal_count']); ?></td>
                    <td class="actions-cell">
                        <!-- CLIENTE: Enlaces que envían peticiones GET al SERVIDOR -->
                        <a href="/index.php?controller=diet&action=show&id=<?php echo htmlspecialchars((string) $plan['id']); ?>"
                           class="btn btn-sm btn-primary">Ver semana</a>
                        <a href="/index.php?controller=diet&action=edit&id=<?php echo htmlspecialchars((string) $plan['id']); ?>"
                           class="btn btn-sm btn-secondary">Editar</a>
                        <!-- CLIENTE: Eliminar se envía por POST con token CSRF (no por un enlace GET) -->
                        <form method="POST" action="/index.php?controller=diet&action=delete" class="inline-form"
                              onsubmit="return confirm('¿Está seguro de eliminar este plan de dieta?');">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $plan['id']); ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
