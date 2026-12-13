<?php
/**
 * Vista: Lista de Rutinas de Ejercicios
 *
 * CLIENTE: Esta vista se renderiza en el navegador del usuario.
 * Muestra las rutinas enviadas por el SERVIDOR y permite filtrar y navegar a acciones CRUD.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Gestión de Rutinas de Ejercicios</h2>

<!-- CLIENTE: Botón que solicita al SERVIDOR el formulario de nueva rutina -->
<div class="actions">
    <a href="/index.php?controller=routine&action=create" class="btn btn-primary">➕ Nueva Rutina</a>
</div>

<!-- CLIENTE: Formulario de filtros GET enviado al SERVIDOR -->
<form method="GET" action="/index.php" class="filter-form">
    <input type="hidden" name="controller" value="routine">
    <input type="hidden" name="action" value="index">

    <div class="filter-grid">
        <div class="form-group">
            <label for="filter_difficulty">Nivel de dificultad</label>
            <select id="filter_difficulty" name="difficulty">
                <option value="">Todos los niveles</option>
                <?php foreach (Routine::DIFFICULTIES as $difficultyOption): ?>
                    <option value="<?php echo htmlspecialchars($difficultyOption, ENT_QUOTES, 'UTF-8'); ?>"
                            <?php if (($filters['difficulty'] ?? '') === $difficultyOption): ?>selected<?php endif; ?>>
                        <?php echo htmlspecialchars($difficultyOption, ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="filter_status">Estado</label>
            <select id="filter_status" name="status">
                <option value="">Todos los estados</option>
                <?php foreach (Routine::STATUSES as $statusKey => $statusLabel): ?>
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
                        <?php echo htmlspecialchars($member['name'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Filtrar</button>
            <a href="/index.php?controller=routine&action=index" class="btn btn-secondary">Limpiar filtros</a>
        </div>
    </div>
</form>

<!-- CLIENTE: Tabla que presenta las rutinas recibidas del SERVIDOR -->
<?php if (empty($routines)): ?>
    <div class="empty-state">
        <?php if (!empty($hasActiveFilters)): ?>
            <p>No se encontraron rutinas que coincidan con los filtros seleccionados.</p>
            <a href="/index.php?controller=routine&action=index" class="btn btn-secondary">Limpiar filtros</a>
        <?php else: ?>
            <p>No hay rutinas de ejercicios registradas.</p>
            <a href="/index.php?controller=routine&action=create" class="btn btn-primary">➕ Crear primera rutina</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Objetivo</th>
                <th>Dificultad</th>
                <th>Duración</th>
                <th>Frecuencia</th>
                <th>Miembro</th>
                <th>Ejercicios</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($routines as $routine): ?>
                <tr>
                    <td><?php echo htmlspecialchars((string) $routine['id'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $routine['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $routine['goal'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $routine['difficulty'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $routine['duration_minutes'] . ' min', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $routine['frequency'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>
                        <?php if (!empty($routine['member_name'])): ?>
                            <?php echo htmlspecialchars((string) $routine['member_name'], ENT_QUOTES, 'UTF-8'); ?>
                        <?php else: ?>
                            <span class="badge badge-info">General</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars((string) ($routine['exercise_count'] ?? 0), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>
                        <span class="badge <?php if (($routine['status'] ?? '') === 'active'): ?>badge-success<?php else: ?>badge-warning<?php endif; ?>">
                            <?php echo htmlspecialchars(Routine::STATUSES[$routine['status']] ?? (string) $routine['status'], ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </td>
                    <td class="actions-cell">
                        <a href="/index.php?controller=routine&action=show&id=<?php echo htmlspecialchars((string) $routine['id'], ENT_QUOTES, 'UTF-8'); ?>"
                           class="btn btn-sm btn-primary">Ver Ejercicios</a>
                        <a href="/index.php?controller=routine&action=edit&id=<?php echo htmlspecialchars((string) $routine['id'], ENT_QUOTES, 'UTF-8'); ?>"
                           class="btn btn-sm btn-secondary">Editar</a>
                        <a href="/index.php?controller=routine&action=delete&id=<?php echo htmlspecialchars((string) $routine['id'], ENT_QUOTES, 'UTF-8'); ?>"
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('¿Está seguro de eliminar esta rutina y todos sus ejercicios asociados?')">Eliminar</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
