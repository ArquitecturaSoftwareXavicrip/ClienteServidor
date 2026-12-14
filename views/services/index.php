<?php
/**
 * Vista: Catálogo de Servicios del Gimnasio
 *
 * CLIENTE: Esta vista se renderiza en el navegador del usuario.
 * Muestra los servicios enviados por el SERVIDOR y permite filtrar y navegar a acciones CRUD.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Gestión de Servicios del Gimnasio</h2>

<!-- CLIENTE: Botón que solicita al SERVIDOR el formulario de nuevo servicio -->
<div class="actions">
    <a href="/index.php?controller=service&action=create" class="btn btn-primary">➕ Nuevo Servicio</a>
</div>

<!-- CLIENTE: Formulario de filtros GET enviado al SERVIDOR -->
<form method="GET" action="/index.php" class="filter-form">
    <input type="hidden" name="controller" value="service">
    <input type="hidden" name="action" value="index">

    <div class="filter-grid">
        <div class="form-group">
            <label for="filter_category">Categoría</label>
            <select id="filter_category" name="category">
                <option value="">Todas las categorías</option>
                <?php foreach (Service::CATEGORIES as $categoryOption): ?>
                    <option value="<?php echo htmlspecialchars($categoryOption, ENT_QUOTES, 'UTF-8'); ?>"
                            <?php if (($filters['category'] ?? '') === $categoryOption): ?>selected<?php endif; ?>>
                        <?php echo htmlspecialchars($categoryOption, ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="filter_status">Disponibilidad</label>
            <select id="filter_status" name="status">
                <option value="">Todos los estados</option>
                <?php foreach (Service::STATUSES as $statusKey => $statusLabel): ?>
                    <option value="<?php echo htmlspecialchars($statusKey, ENT_QUOTES, 'UTF-8'); ?>"
                            <?php if (($filters['status'] ?? '') === $statusKey): ?>selected<?php endif; ?>>
                        <?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="filter_search">Buscar por nombre o especialista</label>
            <input type="text" id="filter_search" name="search"
                   placeholder="Ej: Evaluación, Sofía..."
                   value="<?php echo htmlspecialchars((string) ($filters['search'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Filtrar</button>
            <a href="/index.php?controller=service&action=index" class="btn btn-secondary">Limpiar filtros</a>
        </div>
    </div>
</form>

<!-- CLIENTE: Tabla que presenta el catálogo de servicios recibido del SERVIDOR -->
<?php if (empty($services)): ?>
    <div class="empty-state">
        <?php if (!empty($hasActiveFilters)): ?>
            <p>No se encontraron servicios que coincidan con los filtros seleccionados.</p>
            <a href="/index.php?controller=service&action=index" class="btn btn-secondary">Limpiar filtros</a>
        <?php else: ?>
            <p>No hay servicios registrados en el catálogo.</p>
            <a href="/index.php?controller=service&action=create" class="btn btn-primary">➕ Crear primer servicio</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Servicio</th>
                <th>Categoría</th>
                <th>Precio</th>
                <th>Duración</th>
                <th>Especialista</th>
                <th>Contrataciones</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($services as $service): ?>
                <tr>
                    <td><?php echo htmlspecialchars((string) $service['id'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $service['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $service['category'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>$<?php echo htmlspecialchars(number_format((float) $service['price'], 2), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $service['duration_minutes'] . ' min', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>
                        <?php if (!empty($service['specialist'])): ?>
                            <?php echo htmlspecialchars((string) $service['specialist'], ENT_QUOTES, 'UTF-8'); ?>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars((string) ($service['request_count'] ?? 0), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>
                        <span class="badge <?php if (($service['status'] ?? '') === 'available'): ?>badge-success<?php else: ?>badge-secondary<?php endif; ?>">
                            <?php echo htmlspecialchars(Service::STATUSES[$service['status']] ?? (string) $service['status'], ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </td>
                    <td class="actions-cell">
                        <a href="/index.php?controller=service&action=show&id=<?php echo htmlspecialchars((string) $service['id'], ENT_QUOTES, 'UTF-8'); ?>"
                           class="btn btn-sm btn-primary">Ver Contrataciones</a>
                        <a href="/index.php?controller=service&action=edit&id=<?php echo htmlspecialchars((string) $service['id'], ENT_QUOTES, 'UTF-8'); ?>"
                           class="btn btn-sm btn-secondary">Editar</a>
                        <a href="/index.php?controller=service&action=delete&id=<?php echo htmlspecialchars((string) $service['id'], ENT_QUOTES, 'UTF-8'); ?>"
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('¿Está seguro de eliminar este servicio?')">Eliminar</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
