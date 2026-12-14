<?php
/**
 * Vista: Lista de dietas (CLIENTE)
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Alimentación: dietas semanales</h2>

<div class="actions">
    <a href="/index.php?controller=diet&action=create" class="btn btn-primary">➕ Nueva Dieta</a>
</div>

<table class="table">
    <thead>
        <tr><th>Nombre</th><th>Objetivo</th><th>Calorías diarias</th><th>Comidas planificadas</th><th>Miembros con la dieta hoy</th><th>Acciones</th></tr>
    </thead>
    <tbody>
        <?php if (empty($diets)): ?>
            <tr><td colspan="6" class="text-center">No hay dietas registradas</td></tr>
        <?php endif; ?>
        <?php foreach ($diets as $diet): ?>
            <tr>
                <td><?php echo htmlspecialchars($diet['name']); ?></td>
                <td><?php echo htmlspecialchars($diet['goal']); ?></td>
                <td><?php echo htmlspecialchars($diet['daily_calories']); ?> kcal</td>
                <td><?php echo htmlspecialchars($diet['meal_count']); ?> / 35</td>
                <td><?php echo htmlspecialchars($diet['member_count']); ?></td>
                <td class="actions-cell">
                    <a href="/index.php?controller=diet&action=show&id=<?php echo htmlspecialchars($diet['id']); ?>" class="btn btn-sm btn-primary">Plan semanal</a>
                    <a href="/index.php?controller=diet&action=edit&id=<?php echo htmlspecialchars($diet['id']); ?>" class="btn btn-sm btn-secondary">Editar</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
