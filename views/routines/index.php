<?php
/**
 * Vista: Lista de Rutinas (CLIENTE)
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Gestión de Rutinas de Ejercicios</h2>

<div class="actions">
    <a href="/index.php?controller=routine&action=create" class="btn btn-primary">➕ Nueva Rutina</a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>Nombre</th>
            <th>Objetivo</th>
            <th>Nivel</th>
            <th>Días</th>
            <th>Ejercicios</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($routines)): ?>
            <tr>
                <td colspan="6" class="text-center">No hay rutinas registradas</td>
            </tr>
        <?php else: ?>
            <?php foreach ($routines as $routine): ?>
                <tr>
                    <td><?php echo htmlspecialchars($routine['name']); ?></td>
                    <td><?php echo htmlspecialchars($routine['goal']); ?></td>
                    <td><?php echo htmlspecialchars(ucfirst($routine['level'])); ?></td>
                    <td><?php echo htmlspecialchars($routine['day_count']); ?></td>
                    <td><?php echo htmlspecialchars($routine['exercise_count']); ?></td>
                    <td class="actions-cell">
                        <a href="/index.php?controller=routine&action=show&id=<?php echo htmlspecialchars($routine['id']); ?>" class="btn btn-sm btn-primary">Plan semanal</a>
                        <a href="/index.php?controller=assignment&action=index&routine_id=<?php echo htmlspecialchars($routine['id']); ?>" class="btn btn-sm btn-primary">Asignar</a>
                        <a href="/index.php?controller=routine&action=edit&id=<?php echo htmlspecialchars($routine['id']); ?>" class="btn btn-sm btn-secondary">Editar</a>
                        <form method="POST" action="/index.php?controller=routine&action=delete" style="display:inline"
                              onsubmit="return confirm('¿Está seguro de eliminar esta rutina?')">
                            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($routine['id']); ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
