<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<!-- CLIENTE: Lista de roles y permisos asignados -->
<div class="page-header">
    <h2>Gestión de Roles y Permisos</h2>
    <div class="actions-inline">
        <a href="/index.php?controller=user&amp;action=index" class="btn btn-secondary">Ver Usuarios</a>
        <a href="/index.php?controller=role&amp;action=create" class="btn btn-primary">+ Nuevo Rol</a>
    </div>
</div>

<?php if (empty($roles)): ?>
    <div class="empty-state">
        <p>No hay roles registrados en el sistema.</p>
        <a href="/index.php?controller=role&amp;action=create" class="btn btn-primary">Crear primer rol</a>
    </div>
<?php else: ?>
    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre del Rol</th>
                    <th>Descripción</th>
                    <th>Módulos Permitidos</th>
                    <th>Usuarios</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($roles as $roleItem): ?>
                    <?php
                    $isAdmin = Role::isAdminRole($roleItem);
                    $moduleKeys = Role::parsePermissions((string) $roleItem['permissions']);
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string) $roleItem['id'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars((string) $roleItem['name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                        </td>
                        <td><?php echo htmlspecialchars((string) ($roleItem['description'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <?php if ($isAdmin || trim((string) $roleItem['permissions']) === '*'): ?>
                                <span class="badge badge-info">Acceso Total (*)</span>
                            <?php elseif (empty($moduleKeys)): ?>
                                <span class="badge badge-secondary">Sin módulos</span>
                            <?php else: ?>
                                <?php foreach ($moduleKeys as $modKey): ?>
                                    <span class="badge badge-secondary">
                                        <?php echo htmlspecialchars((string) ($availableModules[$modKey] ?? $modKey), ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars((string) ($roleItem['user_count'] ?? 0), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <?php if (($roleItem['status'] ?? '') === 'active'): ?>
                                <span class="badge badge-success">Activo</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td class="actions-inline">
                            <a href="/index.php?controller=role&amp;action=edit&amp;id=<?php echo htmlspecialchars((string) $roleItem['id'], ENT_QUOTES, 'UTF-8'); ?>"
                               class="btn btn-sm btn-secondary">Editar</a>
                            <?php if (!$isAdmin && (int) ($roleItem['user_count'] ?? 0) === 0): ?>
                                <a href="/index.php?controller=role&amp;action=delete&amp;id=<?php echo htmlspecialchars((string) $roleItem['id'], ENT_QUOTES, 'UTF-8'); ?>"
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirm('¿Está seguro de eliminar este rol?');">Eliminar</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
