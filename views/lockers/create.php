<?php
/**
 * Vista: Crear Casillero
 *
 * CLIENTE: Formulario que captura los datos de un nuevo casillero y los envía al SERVIDOR.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Nuevo Casillero</h2>

<form method="POST" action="/index.php?controller=locker&action=store" class="form">
    <div class="form-group">
        <label for="locker_number">Número del Casillero *</label>
        <input type="text" id="locker_number" name="locker_number" maxlength="20" required
               placeholder="Ej: A-01"
               value="<?php echo htmlspecialchars((string) ($locker['locker_number'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
               class="<?php if (isset($errors['locker_number'])): ?>error<?php endif; ?>">
        <?php if (isset($errors['locker_number'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['locker_number'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="location">Ubicación *</label>
        <select id="location" name="location" required
                class="<?php if (isset($errors['location'])): ?>error<?php endif; ?>">
            <option value="">Seleccione una ubicación</option>
            <?php foreach (Locker::LOCATIONS as $locationOption): ?>
                <option value="<?php echo htmlspecialchars($locationOption, ENT_QUOTES, 'UTF-8'); ?>"
                        <?php if (($locker['location'] ?? '') === $locationOption): ?>selected<?php endif; ?>>
                    <?php echo htmlspecialchars($locationOption, ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['location'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['location'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="status">Estado inicial *</label>
        <select id="status" name="status" required
                class="<?php if (isset($errors['status'])): ?>error<?php endif; ?>">
            <?php foreach (Locker::EDITABLE_STATUSES as $statusKey): ?>
                <option value="<?php echo htmlspecialchars($statusKey, ENT_QUOTES, 'UTF-8'); ?>"
                        <?php if (($locker['status'] ?? 'available') === $statusKey): ?>selected<?php endif; ?>>
                    <?php echo htmlspecialchars(Locker::STATUSES[$statusKey], ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['status'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['status'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="/index.php?controller=locker&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
