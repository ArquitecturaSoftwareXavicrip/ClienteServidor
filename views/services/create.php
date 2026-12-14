<?php
/**
 * Vista: Crear Servicio del Gimnasio
 *
 * CLIENTE: Formulario que captura los datos de un nuevo servicio y los envía al SERVIDOR.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Nuevo Servicio del Gimnasio</h2>

<form method="POST" action="/index.php?controller=service&action=store" class="form">
    <div class="form-group">
        <label for="name">Nombre del Servicio *</label>
        <input type="text" id="name" name="name" maxlength="100" required
               placeholder="Ej: Evaluación Física Inicial"
               value="<?php echo htmlspecialchars((string) ($service['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
               class="<?php if (isset($errors['name'])): ?>error<?php endif; ?>">
        <?php if (isset($errors['name'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['name'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="category">Categoría *</label>
        <select id="category" name="category" required
                class="<?php if (isset($errors['category'])): ?>error<?php endif; ?>">
            <option value="">Seleccione una categoría</option>
            <?php foreach (Service::CATEGORIES as $categoryOption): ?>
                <option value="<?php echo htmlspecialchars($categoryOption, ENT_QUOTES, 'UTF-8'); ?>"
                        <?php if (($service['category'] ?? '') === $categoryOption): ?>selected<?php endif; ?>>
                    <?php echo htmlspecialchars($categoryOption, ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['category'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['category'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="price">Precio Unitario ($) *</label>
        <input type="number" id="price" name="price" step="0.01" min="0" max="10000" required
               placeholder="Ej: 35.00"
               value="<?php echo htmlspecialchars((string) ($service['price'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
               class="<?php if (isset($errors['price'])): ?>error<?php endif; ?>">
        <?php if (isset($errors['price'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['price'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="duration_minutes">Duración Estimada (minutos) *</label>
        <input type="number" id="duration_minutes" name="duration_minutes" min="5" max="480" required
               placeholder="Ej: 60"
               value="<?php echo htmlspecialchars((string) ($service['duration_minutes'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
               class="<?php if (isset($errors['duration_minutes'])): ?>error<?php endif; ?>">
        <?php if (isset($errors['duration_minutes'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['duration_minutes'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="specialist">Especialista / Responsable</label>
        <input type="text" id="specialist" name="specialist" maxlength="100"
               placeholder="Ej: Lic. Sofía Méndez"
               value="<?php echo htmlspecialchars((string) ($service['specialist'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
               class="<?php if (isset($errors['specialist'])): ?>error<?php endif; ?>">
        <?php if (isset($errors['specialist'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['specialist'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="status">Disponibilidad *</label>
        <select id="status" name="status" required
                class="<?php if (isset($errors['status'])): ?>error<?php endif; ?>">
            <?php foreach (Service::STATUSES as $statusKey => $statusLabel): ?>
                <option value="<?php echo htmlspecialchars($statusKey, ENT_QUOTES, 'UTF-8'); ?>"
                        <?php if (($service['status'] ?? 'available') === $statusKey): ?>selected<?php endif; ?>>
                    <?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['status'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['status'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="description">Descripción</label>
        <textarea id="description" name="description" rows="3"
                  placeholder="Detalle del alcance o beneficios del servicio"><?php echo htmlspecialchars((string) ($service['description'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="/index.php?controller=service&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
