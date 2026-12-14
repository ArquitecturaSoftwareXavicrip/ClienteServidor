<?php
/**
 * Vista: Nuevo ejercicio propio (CLIENTE)
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Nuevo ejercicio</h2>

<form method="POST" action="/index.php?controller=exercise&action=store" class="form">
    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
    <div class="form-group">
        <label for="name">Nombre *</label>
        <input type="text" id="name" name="name" required maxlength="100" value="<?php echo htmlspecialchars($old['name'] ?? ''); ?>">
        <span class="error-message"><?php echo htmlspecialchars($errors['name'] ?? ''); ?></span>
    </div>
    <div class="form-group">
        <label for="muscle">Músculo *</label>
        <select id="muscle" name="muscle" required>
            <?php foreach (Exercise::MUSCLES as $key => $label): ?>
                <option value="<?php echo htmlspecialchars($key); ?>" <?php echo htmlspecialchars(($old['muscle'] ?? '') === $key ? 'selected' : ''); ?>><?php echo htmlspecialchars($label); ?></option>
            <?php endforeach; ?>
        </select>
        <span class="error-message"><?php echo htmlspecialchars($errors['muscle'] ?? ''); ?></span>
    </div>
    <div class="form-group">
        <label for="equipment">Equipo</label>
        <select id="equipment" name="equipment">
            <option value="">Sin equipo indicado</option>
            <?php foreach (Exercise::EQUIPMENT as $key => $label): ?>
                <option value="<?php echo htmlspecialchars($key); ?>" <?php echo htmlspecialchars(($old['equipment'] ?? '') === $key ? 'selected' : ''); ?>><?php echo htmlspecialchars($label); ?></option>
            <?php endforeach; ?>
        </select>
        <span class="error-message"><?php echo htmlspecialchars($errors['equipment'] ?? ''); ?></span>
    </div>
    <div class="form-group">
        <label for="instructions">Instrucciones (un paso por línea)</label>
        <textarea id="instructions" name="instructions" rows="6" maxlength="4000"><?php echo htmlspecialchars($old['instructions'] ?? ''); ?></textarea>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="/index.php?controller=exercise&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
