<?php
/**
 * Vista: Detalle de Servicio y Contrataciones
 *
 * CLIENTE: Presenta la ficha del servicio y su historial de contrataciones del SERVIDOR.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Detalle de Servicio: <?php echo htmlspecialchars((string) $service['name'], ENT_QUOTES, 'UTF-8'); ?></h2>

<div class="actions-inline">
    <a href="/index.php?controller=service&action=index" class="btn btn-secondary">⬅️ Volver a Servicios</a>
    <?php if (($service['status'] ?? '') === 'available'): ?>
        <a href="/index.php?controller=service&action=createRequest&service_id=<?php echo htmlspecialchars((string) $service['id'], ENT_QUOTES, 'UTF-8'); ?>"
           class="btn btn-primary">➕ Registrar Contratación</a>
    <?php endif; ?>
    <a href="/index.php?controller=service&action=edit&id=<?php echo htmlspecialchars((string) $service['id'], ENT_QUOTES, 'UTF-8'); ?>"
       class="btn btn-secondary">Editar Servicio</a>
    <a href="/index.php?controller=service&action=delete&id=<?php echo htmlspecialchars((string) $service['id'], ENT_QUOTES, 'UTF-8'); ?>"
       class="btn btn-danger"
       onclick="return confirm('¿Está seguro de eliminar este servicio?')">Eliminar Servicio</a>
</div>

<section class="routine-summary">
    <h3>Información del Servicio</h3>
    <div class="detail-grid">
        <div class="detail-item">
            <strong>Categoría</strong>
            <span><?php echo htmlspecialchars((string) $service['category'], ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <div class="detail-item">
            <strong>Precio Unitario</strong>
            <span>$<?php echo htmlspecialchars(number_format((float) $service['price'], 2), ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <div class="detail-item">
            <strong>Duración Estimada</strong>
            <span><?php echo htmlspecialchars((string) $service['duration_minutes'] . ' minutos', ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <div class="detail-item">
            <strong>Especialista</strong>
            <span>
                <?php if (!empty($service['specialist'])): ?>
                    <?php echo htmlspecialchars((string) $service['specialist'], ENT_QUOTES, 'UTF-8'); ?>
                <?php else: ?>
                    -
                <?php endif; ?>
            </span>
        </div>
        <div class="detail-item">
            <strong>Disponibilidad</strong>
            <span class="badge <?php if (($service['status'] ?? '') === 'available'): ?>badge-success<?php else: ?>badge-secondary<?php endif; ?>">
                <?php echo htmlspecialchars(Service::STATUSES[$service['status']] ?? (string) $service['status'], ENT_QUOTES, 'UTF-8'); ?>
            </span>
        </div>
        <div class="detail-item">
            <strong>Total Contrataciones</strong>
            <span><?php echo htmlspecialchars((string) count($requests), ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
    </div>

    <?php if (!empty($service['description'])): ?>
        <div class="detail-item" style="margin-top: 1rem;">
            <strong>Descripción</strong>
            <p><?php echo nl2br(htmlspecialchars((string) $service['description'], ENT_QUOTES, 'UTF-8')); ?></p>
        </div>
    <?php endif; ?>
</section>

<h3>Contrataciones de Miembros</h3>

<?php if (($service['status'] ?? '') !== 'available'): ?>
    <div class="alert alert-error">
        Este servicio está marcado como <strong>No disponible</strong>; no admite nuevas contrataciones, pero puede gestionar su historial existente.
    </div>
<?php endif; ?>

<?php if (empty($requests)): ?>
    <div class="empty-state">
        <p>Este servicio aún no tiene contrataciones registradas (0 contrataciones).</p>
        <?php if (($service['status'] ?? '') === 'available'): ?>
            <a href="/index.php?controller=service&action=createRequest&service_id=<?php echo htmlspecialchars((string) $service['id'], ENT_QUOTES, 'UTF-8'); ?>"
               class="btn btn-primary">➕ Registrar primera contratación</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Miembro</th>
                <th>Fecha</th>
                <th>Monto Acordado</th>
                <th>Estado</th>
                <th>Notas</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($requests as $requestItem): ?>
                <tr>
                    <td><?php echo htmlspecialchars((string) $requestItem['id'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $requestItem['member_name'] . ' (' . $requestItem['member_email'] . ')', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $requestItem['service_date'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>$<?php echo htmlspecialchars(number_format((float) $requestItem['agreed_amount'], 2), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>
                        <span class="badge <?php if ($requestItem['status'] === 'completed'): ?>badge-success<?php elseif ($requestItem['status'] === 'confirmed'): ?>badge-info<?php elseif ($requestItem['status'] === 'cancelled'): ?>badge-danger<?php else: ?>badge-warning<?php endif; ?>">
                            <?php echo htmlspecialchars(ServiceRequest::STATUSES[$requestItem['status']] ?? (string) $requestItem['status'], ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </td>
                    <td>
                        <?php if (!empty($requestItem['notes'])): ?>
                            <?php echo nl2br(htmlspecialchars((string) $requestItem['notes'], ENT_QUOTES, 'UTF-8')); ?>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                    <td class="actions-cell">
                        <a href="/index.php?controller=service&action=editRequest&id=<?php echo htmlspecialchars((string) $requestItem['id'], ENT_QUOTES, 'UTF-8'); ?>"
                           class="btn btn-sm btn-secondary">Editar</a>
                        <a href="/index.php?controller=service&action=deleteRequest&id=<?php echo htmlspecialchars((string) $requestItem['id'], ENT_QUOTES, 'UTF-8'); ?>"
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('¿Está seguro de eliminar esta contratación?')">Eliminar</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
