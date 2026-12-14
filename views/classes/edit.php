<?php
require __DIR__ . '/../layouts/header.php';
?>

<h2>Editar Clase</h2>

<form method="POST" action="/index.php?controller=class&amp;action=update" class="form">
    <?php echo Security::csrfField(); ?>
    <input type="hidden" name="id" value="<?php echo Security::e($formData['id'] ?? ''); ?>">

    <div class="form-group">
        <label for="name">Nombre de la Clase <span aria-hidden="true">*</span></label>
        <input type="text"
               id="name"
               name="name"
               required
               maxlength="100"
               value="<?php echo Security::e($formData['name'] ?? ''); ?>"
               class="<?php echo isset($errors['name']) ? 'error' : ''; ?>">
        <?php if (isset($errors['name'])): ?>
            <span class="error-message"><?php echo Security::e($errors['name']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="instructor_id">Instructor <span aria-hidden="true">*</span></label>
        <select id="instructor_id"
                name="instructor_id"
                required
                class="<?php echo isset($errors['instructor_id']) ? 'error' : ''; ?>">
            <option value="">Seleccione un instructor</option>
            <?php foreach ($instructors as $inst): ?>
                <option value="<?php echo Security::e($inst['id']); ?>"
                        <?php echo (string) ($formData['instructor_id'] ?? '') === (string) $inst['id'] ? 'selected' : ''; ?>>
                    <?php
                    $label = (string) $inst['name'];
                    if (!empty($inst['specialization'])) {
                        $label .= ' — ' . (string) $inst['specialization'];
                    }
                    if (($inst['status'] ?? 'active') !== 'active') {
                        $label .= ' (Inactivo)';
                    }
                    echo Security::e($label);
                    ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['instructor_id'])): ?>
            <span class="error-message"><?php echo Security::e($errors['instructor_id']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="schedule_time">Horario <span aria-hidden="true">*</span></label>
        <input type="time"
               id="schedule_time"
               name="schedule_time"
               required
               value="<?php echo Security::e($formData['schedule_time'] ?? ''); ?>"
               class="<?php echo isset($errors['schedule_time']) ? 'error' : ''; ?>">
        <?php if (isset($errors['schedule_time'])): ?>
            <span class="error-message"><?php echo Security::e($errors['schedule_time']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="schedule_days">Días de la Semana <span aria-hidden="true">*</span></label>
        <input type="text"
               id="schedule_days"
               name="schedule_days"
               required
               maxlength="50"
               value="<?php echo Security::e($formData['schedule_days'] ?? ''); ?>"
               class="<?php echo isset($errors['schedule_days']) ? 'error' : ''; ?>">
        <?php if (isset($errors['schedule_days'])): ?>
            <span class="error-message"><?php echo Security::e($errors['schedule_days']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="capacity">Capacidad <span aria-hidden="true">*</span></label>
        <input type="number"
               id="capacity"
               name="capacity"
               required
               min="1"
               max="500"
               value="<?php echo Security::e($formData['capacity'] ?? ''); ?>"
               class="<?php echo isset($errors['capacity']) ? 'error' : ''; ?>">
        <?php if (isset($errors['capacity'])): ?>
            <span class="error-message"><?php echo Security::e($errors['capacity']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="description">Descripción</label>
        <textarea id="description" name="description" rows="3" maxlength="1000"><?php echo Security::e($formData['description'] ?? ''); ?></textarea>
        <?php if (isset($errors['description'])): ?>
            <span class="error-message"><?php echo Security::e($errors['description']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Actualizar clase</button>
        <a href="/index.php?controller=class&amp;action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
