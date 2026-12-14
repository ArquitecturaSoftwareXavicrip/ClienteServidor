<?php
/**
 * Vista: Lista de Planes de Alimentación
 *
 * CLIENTE: Se renderiza en el navegador del usuario.
 * Muestra los planes enviados por el SERVIDOR y permite filtrar y navegar a las acciones.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Gestión de Alimentación (Dieta Semanal)</h2>

<!-- CLIENTE: Botón que solicita al SERVIDOR el formulario de nuevo plan -->
<div class="actions">
    <a href="/index.php?controller=diet&action=create" class="btn btn-primary">➕ Nuevo Plan</a>
</div>

<!-- CLIENTE: Formulario de filtros GET enviado al SERVIDOR -->
<form method="GET" action="/index.php" class="filter-form">
    <input type="hidden" name="controller" value="diet">
    <input type="hidden" name="action" value="index">

    <div class="filter-grid">
        <div class="form-group">
            <label for="filter_goal">Objetivo</label>
            <select id="filter_goal" name="goal">
                <option value="">Todos los objetivos</option>
                <?php foreach (DietPlan::GOALS as $goalOption): ?>
                    <option value="<?php echo htmlspecialchars($goalOption, ENT_QUOTES, 'UTF-8'); ?>"
                            <?php if (($filters['goal'] ?? '') === $goalOption): ?>selected<?php endif; ?>>
                        <?php echo htmlspecialchars($goalOption, ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="filter_status">Estado</label>
            <select id="filter_status" name="status">
                <option value="">Todos los estados</option>
                <?php foreach (DietPlan::STATUSES as $statusKey => $statusLabel): ?>
                    <option value="<?php echo htmlspecialchars($statusKey, ENT_QUOTES, 'UTF-8'); ?>"
                            <?php if (($filters['status'] ?? '') === $statusKey): ?>selected<?php endif; ?>>
                        <?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="filter_member_id">Miembro asignado</label>
            <select id="filter_member_id" name="member_id">
                <option value="">Todos</option>
                <option value="general" <?php if (($filters['member_id'] ?? '') === 'general'): ?>selected<?php endif; ?>>
                    General (sin miembro asignado)
                </option>
                <?php foreach ($members as $member): ?>
                    <option value="<?php echo htmlspecialchars((string) $member['id'], ENT_QUOTES, 'UTF-8'); ?>"
                            <?php if (($filters['member_id'] ?? '') === (string) $member['id']): ?>selected<?php endif; ?>>
                        <?php echo htmlspecialchars((string) $member['name'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Filtrar</button>
            <a href="/index.php?controller=diet&action=index" class="btn btn-secondary">Limpiar filtros</a>
        </div>
    </div>
</form>

<!-- CLIENTE: Tabla que presenta los planes recibidos del SERVIDOR -->
<?php if (empty($plans)): ?>
    <div class="empty-state">
        <?php if (!empty($hasActiveFilters)): ?>
            <p>No se encontraron planes que coincidan con los filtros seleccionados.</p>
            <a href="/index.php?controller=diet&action=index" class="btn btn-secondary">Limpiar filtros</a>
        <?php else: ?>
            <p>No hay planes de alimentación registrados.</p>
            <a href="/index.php?controller=diet&action=create" class="btn btn-primary">➕ Crear primer plan</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Objetivo</th>
                <th>Meta diaria</th>
                <th>Miembro</th>
                <th>Comidas</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($plans as $plan): ?>
                <tr>
                    <td><?php echo htmlspecialchars((string) $plan['id'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $plan['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $plan['goal'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $plan['daily_calories'] . ' kcal', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>
                        <?php if (!empty($plan['member_name'])): ?>
                            <?php echo htmlspecialchars((string) $plan['member_name'], ENT_QUOTES, 'UTF-8'); ?>
                        <?php else: ?>
                            <span class="badge badge-info">General</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars((string) ($plan['meal_count'] ?? 0), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>
                        <span class="badge <?php if (($plan['status'] ?? '') === 'active'): ?>badge-success<?php else: ?>badge-warning<?php endif; ?>">
                            <?php echo htmlspecialchars(DietPlan::STATUSES[$plan['status']] ?? (string) $plan['status'], ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </td>
                    <td class="actions-cell">
                        <a href="/index.php?controller=diet&action=show&id=<?php echo htmlspecialchars((string) $plan['id'], ENT_QUOTES, 'UTF-8'); ?>"
                           class="btn btn-sm btn-primary">Ver dieta</a>
                        <a href="/index.php?controller=diet&action=edit&id=<?php echo htmlspecialchars((string) $plan['id'], ENT_QUOTES, 'UTF-8'); ?>"
                           class="btn btn-sm btn-secondary">Editar</a>
                        <form method="POST" action="/index.php?controller=diet&action=delete" class="inline-form">
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $plan['id'], ENT_QUOTES, 'UTF-8'); ?>">
                            <button type="submit" class="btn btn-sm btn-danger"
                                    onclick="return confirm('¿Está seguro de eliminar este plan y todas sus comidas?')">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
