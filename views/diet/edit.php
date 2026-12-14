<?php
/**
 * Vista: Editar Plan de Alimentación
 *
 * CLIENTE: Formulario que captura los datos del plan y los envía al SERVIDOR.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Editar Plan de Alimentación</h2>

<form method="POST" action="/index.php?controller=diet&action=update" class="form">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $plan['id'], ENT_QUOTES, 'UTF-8'); ?>">

    <div class="form-group">
        <label for="name">Nombre del Plan *</label>
        <input type="text" id="name" name="name" maxlength="100" required
               placeholder="Ej: Pérdida de Peso Base"
               value="<?php echo htmlspecialchars((string) ($plan['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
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
            <?php foreach (DietPlan::GOALS as $goalOption): ?>
                <option value="<?php echo htmlspecialchars($goalOption, ENT_QUOTES, 'UTF-8'); ?>"
                        <?php if (($plan['goal'] ?? '') === $goalOption): ?>selected<?php endif; ?>>
                    <?php echo htmlspecialchars($goalOption, ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['goal'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['goal'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="daily_calories">Calorías diarias objetivo (kcal) *</label>
        <input type="number" id="daily_calories" name="daily_calories" min="500" max="10000" required
               placeholder="Ej: 2000"
               value="<?php echo htmlspecialchars((string) ($plan['daily_calories'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
               class="<?php if (isset($errors['daily_calories'])): ?>error<?php endif; ?>">
        <?php if (isset($errors['daily_calories'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['daily_calories'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="member_id">Miembro Asignado</label>
        <select id="member_id" name="member_id"
                class="<?php if (isset($errors['member_id'])): ?>error<?php endif; ?>">
            <option value="">General (sin miembro asignado)</option>
            <?php foreach ($members as $member): ?>
                <option value="<?php echo htmlspecialchars((string) $member['id'], ENT_QUOTES, 'UTF-8'); ?>"
                        <?php if ((string) ($plan['member_id'] ?? '') === (string) $member['id']): ?>selected<?php endif; ?>>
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
            <?php foreach (DietPlan::STATUSES as $statusKey => $statusLabel): ?>
                <option value="<?php echo htmlspecialchars($statusKey, ENT_QUOTES, 'UTF-8'); ?>"
                        <?php if (($plan['status'] ?? 'active') === $statusKey): ?>selected<?php endif; ?>>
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
                  placeholder="Indicaciones generales del plan"><?php echo htmlspecialchars((string) ($plan['description'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Actualizar</button>
        <a href="/index.php?controller=diet&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
