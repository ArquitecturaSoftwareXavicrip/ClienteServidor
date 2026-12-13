<?php
/**
 * Vista: Crear Rutina de Ejercicios
 *
 * CLIENTE: Formulario que captura los datos de una nueva rutina y los envía al SERVIDOR.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Nueva Rutina de Ejercicios</h2>

<form method="POST" action="/index.php?controller=routine&action=store" class="form">
    <div class="form-group">
        <label for="name">Nombre de la Rutina *</label>
        <input type="text" id="name" name="name" maxlength="100" required
               placeholder="Ej: Fuerza Base Cuerpo Completo"
               value="<?php echo htmlspecialchars((string) ($routine['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
               class="<?php if (isset($errors['name'])): ?>error<?php endif; ?>">
        <?php if (isset($errors['name'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['name'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="goal">Objetivo *</label>
        <select id="goal" name="goal" required
                class="<?php if (isset($errors['goal'])): ?>error<?php endif; ?>">
            <option value="">Seleccione un objetivo</option>
            <?php foreach (Routine::GOALS as $goalOption): ?>
                <option value="<?php echo htmlspecialchars($goalOption, ENT_QUOTES, 'UTF-8'); ?>"
                        <?php if (($routine['goal'] ?? '') === $goalOption): ?>selected<?php endif; ?>>
                    <?php echo htmlspecialchars($goalOption, ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['goal'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['goal'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="difficulty">Nivel de Dificultad *</label>
        <select id="difficulty" name="difficulty" required
                class="<?php if (isset($errors['difficulty'])): ?>error<?php endif; ?>">
            <option value="">Seleccione un nivel</option>
            <?php foreach (Routine::DIFFICULTIES as $difficultyOption): ?>
                <option value="<?php echo htmlspecialchars($difficultyOption, ENT_QUOTES, 'UTF-8'); ?>"
                        <?php if (($routine['difficulty'] ?? '') === $difficultyOption): ?>selected<?php endif; ?>>
                    <?php echo htmlspecialchars($difficultyOption, ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['difficulty'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['difficulty'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="duration_minutes">Duración Estimada (minutos) *</label>
        <input type="number" id="duration_minutes" name="duration_minutes" min="1" max="300" required
               placeholder="Ej: 45"
               value="<?php echo htmlspecialchars((string) ($routine['duration_minutes'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
               class="<?php if (isset($errors['duration_minutes'])): ?>error<?php endif; ?>">
        <?php if (isset($errors['duration_minutes'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['duration_minutes'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="frequency">Frecuencia Semanal *</label>
        <input type="text" id="frequency" name="frequency" maxlength="100" required
               placeholder="Ej: Lunes, Miércoles, Viernes"
               value="<?php echo htmlspecialchars((string) ($routine['frequency'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
               class="<?php if (isset($errors['frequency'])): ?>error<?php endif; ?>">
        <?php if (isset($errors['frequency'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['frequency'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="member_id">Miembro Asignado</label>
        <select id="member_id" name="member_id"
                class="<?php if (isset($errors['member_id'])): ?>error<?php endif; ?>">
            <option value="">General (sin miembro asignado)</option>
            <?php foreach ($members as $member): ?>
                <option value="<?php echo htmlspecialchars((string) $member['id'], ENT_QUOTES, 'UTF-8'); ?>"
                        <?php if ((string) ($routine['member_id'] ?? '') === (string) $member['id']): ?>selected<?php endif; ?>>
                    <?php echo htmlspecialchars($member['name'] . ' - ' . $member['email'], ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['member_id'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['member_id'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="status">Estado *</label>
        <select id="status" name="status" required
                class="<?php if (isset($errors['status'])): ?>error<?php endif; ?>">
            <?php foreach (Routine::STATUSES as $statusKey => $statusLabel): ?>
                <option value="<?php echo htmlspecialchars($statusKey, ENT_QUOTES, 'UTF-8'); ?>"
                        <?php if (($routine['status'] ?? 'active') === $statusKey): ?>selected<?php endif; ?>>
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
                  placeholder="Indicaciones generales de la rutina"><?php echo htmlspecialchars((string) ($routine['description'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="/index.php?controller=routine&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
