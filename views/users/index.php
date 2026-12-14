<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<!-- CLIENTE: Lista de usuarios con filtros de búsqueda, rol y estado -->
<div class="page-header">
    <h2>Gestión de Usuarios</h2>
    <div class="actions-inline">
        <a href="/index.php?controller=role&amp;action=index" class="btn btn-secondary">Gestionar Roles</a>
        <a href="/index.php?controller=user&amp;action=create" class="btn btn-primary">+ Nuevo Usuario</a>
    </div>
</div>

<form method="GET" action="/index.php" class="filter-panel">
    <input type="hidden" name="controller" value="user">
    <input type="hidden" name="action" value="index">
    <div class="filter-grid">
        <div class="form-group">
            <label for="search">Buscar por nombre o correo</label>
            <input
                type="text"
                id="search"
                name="search"
                value="<?php echo htmlspecialchars((string) ($filters['search'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                placeholder="Ej: Carlos o admin@..."
            >
        </div>

        <div class="form-group">
            <label for="role_id">Rol</label>
            <select id="role_id" name="role_id">
                <option value="">Todos los roles</option>
                <?php foreach ($roles as $role): ?>
                    <option value="<?php echo htmlspecialchars((string) $role['id'], ENT_QUOTES, 'UTF-8'); ?>"
                        <?php if ((int) ($filters['role_id'] ?? 0) === (int) $role['id']): ?>selected<?php endif; ?>>
                        <?php echo htmlspecialchars((string) $role['name'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="status">Estado</label>
            <select id="status" name="status">
                <option value="">Todos</option>
                <?php foreach (User::STATUSES as $statusKey => $statusLabel): ?>
                    <option value="<?php echo htmlspecialchars($statusKey, ENT_QUOTES, 'UTF-8'); ?>"
                        <?php if (($filters['status'] ?? '') === $statusKey): ?>selected<?php endif; ?>>
                        <?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group" style="display:flex; align-items:flex-end; gap:0.5rem;">
            <button type="submit" class="btn btn-primary">Filtrar</button>
            <a href="/index.php?controller=user&amp;action=index" class="btn btn-secondary">Limpiar</a>
        </div>
    </div>
</form>

<?php if (empty($users)): ?>
    <div class="empty-state">
        <?php if (!empty($hasActiveFilters)): ?>
            <p>No se encontraron usuarios para los filtros aplicados.</p>
            <a href="/index.php?controller=user&amp;action=index" class="btn btn-secondary">Limpiar filtros</a>
        <?php else: ?>
            <p>No hay usuarios registrados en el sistema.</p>
            <a href="/index.php?controller=user&amp;action=create" class="btn btn-primary">Registrar primer usuario</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Correo Electrónico</th>
                    <th>Rol</th>
                    <th>Estado</th>
                    <th>Último Acceso</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $userItem): ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string) $userItem['id'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars((string) $userItem['name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                            <?php if ($currentUser !== null && (int) $currentUser['id'] === (int) $userItem['id']): ?>
                                <span class="badge badge-info">Tú</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars((string) $userItem['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <span class="badge badge-secondary">
                                <?php echo htmlspecialchars((string) $userItem['role_name'], ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </td>
                        <td>
                            <?php if (($userItem['status'] ?? '') === 'active'): ?>
                                <span class="badge badge-success">Activo</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($userItem['last_login_at'])): ?>
                                <?php echo htmlspecialchars((string) date('d/m/Y H:i', strtotime((string) $userItem['last_login_at'])), ENT_QUOTES, 'UTF-8'); ?>
                            <?php else: ?>
                                Sin registros
                            <?php endif; ?>
                        </td>
                        <td class="actions-inline">
                            <a href="/index.php?controller=user&amp;action=edit&amp;id=<?php echo htmlspecialchars((string) $userItem['id'], ENT_QUOTES, 'UTF-8'); ?>"
                               class="btn btn-sm btn-secondary">Editar</a>
                            <?php if ($currentUser === null || (int) $currentUser['id'] !== (int) $userItem['id']): ?>
                                <a href="/index.php?controller=user&amp;action=delete&amp;id=<?php echo htmlspecialchars((string) $userItem['id'], ENT_QUOTES, 'UTF-8'); ?>"
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirm('¿Está seguro de eliminar este usuario?');">Eliminar</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
