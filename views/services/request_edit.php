<?php
/**
 * Vista: Editar Contratación de Servicio
 *
 * CLIENTE: Formulario que muestra los datos actuales de la contratación recibidos del SERVIDOR.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Editar Contratación: <?php echo htmlspecialchars((string) $service['name'], ENT_QUOTES, 'UTF-8'); ?></h2>

<form method="POST" action="/index.php?controller=service&action=updateRequest" class="form">
    <input type="hidden" name="id"
           value="<?php echo htmlspecialchars((string) $requestItem['id'], ENT_QUOTES, 'UTF-8'); ?>">
    <input type="hidden" name="service_id"
           value="<?php echo htmlspecialchars((string) $service['id'], ENT_QUOTES, 'UTF-8'); ?>">

    <div class="form-group">
        <label for="member_id">Miembro *</label>
        <select id="member_id" name="member_id" required
                class="<?php if (isset($errors['member_id'])): ?>error<?php endif; ?>">
            <option value="">Seleccione un miembro</option>
            <?php foreach ($members as $member): ?>
                <option value="<?php echo htmlspecialchars((string) $member['id'], ENT_QUOTES, 'UTF-8'); ?>"
                        <?php if ((string) ($requestItem['member_id'] ?? '') === (string) $member['id']): ?>selected<?php endif; ?>>
                    <?php echo htmlspecialchars($member['name'] . ' - ' . $member['email'], ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['member_id'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['member_id'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="service_date">Fecha del Servicio *</label>
        <input type="date" id="service_date" name="service_date" required
               value="<?php echo htmlspecialchars((string) ($requestItem['service_date'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
               class="<?php if (isset($errors['service_date'])): ?>error<?php endif; ?>">
        <?php if (isset($errors['service_date'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['service_date'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="agreed_amount">Monto Acordado ($) *</label>
        <input type="number" id="agreed_amount" name="agreed_amount" step="0.01" min="0" max="10000" required
               value="<?php echo htmlspecialchars((string) ($requestItem['agreed_amount'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
               class="<?php if (isset($errors['agreed_amount'])): ?>error<?php endif; ?>">
        <?php if (isset($errors['agreed_amount'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['agreed_amount'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="status">Estado *</label>
        <select id="status" name="status" required
                class="<?php if (isset($errors['status'])): ?>error<?php endif; ?>">
            <?php foreach (ServiceRequest::STATUSES as $statusKey => $statusLabel): ?>
                <option value="<?php echo htmlspecialchars($statusKey, ENT_QUOTES, 'UTF-8'); ?>"
                        <?php if (($requestItem['status'] ?? 'pending') === $statusKey): ?>selected<?php endif; ?>>
                    <?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['status'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['status'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="notes">Notas</label>
        <textarea id="notes" name="notes" rows="3"><?php echo htmlspecialchars((string) ($requestItem['notes'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Actualizar Contratación</button>
        <a href="/index.php?controller=service&action=show&id=<?php echo htmlspecialchars((string) $service['id'], ENT_QUOTES, 'UTF-8'); ?>"
           class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
