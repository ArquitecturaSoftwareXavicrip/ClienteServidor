<?php
/**
 * Vista: Lista de Casilleros
 *
 * CLIENTE: Se renderiza en el navegador del usuario.
 * Muestra los casilleros enviados por el SERVIDOR y permite filtrar y ejecutar acciones.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Gestión de Casilleros</h2>

<!-- CLIENTE: Botón que solicita al SERVIDOR el formulario de nuevo casillero -->
<div class="actions">
    <a href="/index.php?controller=locker&action=create" class="btn btn-primary">➕ Nuevo Casillero</a>
</div>

<!-- CLIENTE: Formulario de filtros GET enviado al SERVIDOR -->
<form method="GET" action="/index.php" class="filter-form">
    <input type="hidden" name="controller" value="locker">
    <input type="hidden" name="action" value="index">

    <div class="filter-grid">
        <div class="form-group">
            <label for="filter_status">Estado</label>
            <select id="filter_status" name="status">
                <option value="">Todos los estados</option>
                <?php foreach (Locker::STATUSES as $statusKey => $statusLabel): ?>
                    <option value="<?php echo htmlspecialchars($statusKey, ENT_QUOTES, 'UTF-8'); ?>"
                            <?php if (($filters['status'] ?? '') === $statusKey): ?>selected<?php endif; ?>>
                        <?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="filter_location">Ubicación</label>
            <select id="filter_location" name="location">
                <option value="">Todas las ubicaciones</option>
                <?php foreach (Locker::LOCATIONS as $locationOption): ?>
                    <option value="<?php echo htmlspecialchars($locationOption, ENT_QUOTES, 'UTF-8'); ?>"
                            <?php if (($filters['location'] ?? '') === $locationOption): ?>selected<?php endif; ?>>
                        <?php echo htmlspecialchars($locationOption, ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="filter_member_id">Miembro</label>
            <select id="filter_member_id" name="member_id">
                <option value="">Todos</option>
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
            <a href="/index.php?controller=locker&action=index" class="btn btn-secondary">Limpiar filtros</a>
        </div>
    </div>
</form>

<!-- CLIENTE: Tabla que presenta los casilleros recibidos del SERVIDOR -->
<?php if (empty($lockers)): ?>
    <div class="empty-state">
        <?php if (!empty($hasActiveFilters)): ?>
            <p>No se encontraron casilleros que coincidan con los filtros seleccionados.</p>
            <a href="/index.php?controller=locker&action=index" class="btn btn-secondary">Limpiar filtros</a>
        <?php else: ?>
            <p>No hay casilleros registrados.</p>
            <a href="/index.php?controller=locker&action=create" class="btn btn-primary">➕ Registrar primer casillero</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Número</th>
                <th>Ubicación</th>
                <th>Estado</th>
                <th>Miembro</th>
                <th>Asignado el</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($lockers as $locker): ?>
                <tr>
                    <td><?php echo htmlspecialchars((string) $locker['id'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $locker['locker_number'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $locker['location'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>
                        <span class="badge <?php if ($locker['status'] === 'available'): ?>badge-success<?php elseif ($locker['status'] === 'occupied'): ?>badge-info<?php else: ?>badge-warning<?php endif; ?>">
                            <?php echo htmlspecialchars(Locker::STATUSES[$locker['status']] ?? (string) $locker['status'], ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </td>
                    <td>
                        <?php if (!empty($locker['member_name'])): ?>
                            <?php echo htmlspecialchars((string) $locker['member_name'], ENT_QUOTES, 'UTF-8'); ?>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($locker['assigned_at'])): ?>
                            <?php echo htmlspecialchars((string) $locker['assigned_at'], ENT_QUOTES, 'UTF-8'); ?>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                    <td class="actions-cell">
                        <?php if ($locker['status'] === 'available'): ?>
                            <a href="/index.php?controller=locker&action=assign&id=<?php echo htmlspecialchars((string) $locker['id'], ENT_QUOTES, 'UTF-8'); ?>"
                               class="btn btn-sm btn-primary">Asignar</a>
                        <?php endif; ?>

                        <?php if ($locker['status'] === 'occupied'): ?>
                            <form method="POST" action="/index.php?controller=locker&action=release" class="inline-form">
                                <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $locker['id'], ENT_QUOTES, 'UTF-8'); ?>">
                                <button type="submit" class="btn btn-sm btn-secondary"
                                        onclick="return confirm('¿Liberar este casillero?')">Liberar</button>
                            </form>
                        <?php endif; ?>

                        <a href="/index.php?controller=locker&action=edit&id=<?php echo htmlspecialchars((string) $locker['id'], ENT_QUOTES, 'UTF-8'); ?>"
                           class="btn btn-sm btn-secondary">Editar</a>

                        <?php if ($locker['status'] !== 'occupied'): ?>
                            <form method="POST" action="/index.php?controller=locker&action=delete" class="inline-form">
                                <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $locker['id'], ENT_QUOTES, 'UTF-8'); ?>">
                                <button type="submit" class="btn btn-sm btn-danger"
                                        onclick="return confirm('¿Está seguro de eliminar este casillero?')">Eliminar</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
