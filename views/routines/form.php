<?php
/**
 * Vista: Crear / Editar Rutina (CLIENTE)
 */

require_once __DIR__ . '/../layouts/header.php';

// Si el CLIENTE envió un arreglo en lugar de texto, se ignora
$old = array_filter($old, 'is_scalar');
?>

<h2><?php echo htmlspecialchars($routine ? 'Editar Rutina' : 'Nueva Rutina'); ?></h2>

<form method="POST" class="form"
      action="/index.php?controller=routine&action=<?php echo htmlspecialchars($routine ? 'update' : 'store'); ?>">
    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION['csrf']); ?>">
    <?php if ($routine): ?>
        <input type="hidden" name="id" value="<?php echo htmlspecialchars($routine['id']); ?>">
    <?php endif; ?>

    <div class="form-group">
        <label for="name">Nombre *</label>
        <input type="text" id="name" name="name" required maxlength="100" value="<?php echo htmlspecialchars($old['name'] ?? ''); ?>">
        <span class="error-message"><?php echo htmlspecialchars($errors['name'] ?? ''); ?></span>
    </div>

    <div class="form-group">
        <label for="goal">Objetivo *</label>
        <input type="text" id="goal" name="goal" required maxlength="150" placeholder="Ej: Ganar fuerza"
               value="<?php echo htmlspecialchars($old['goal'] ?? ''); ?>">
        <span class="error-message"><?php echo htmlspecialchars($errors['goal'] ?? ''); ?></span>
    </div>

    <div class="form-group">
        <label for="level">Nivel *</label>
        <select id="level" name="level" required>
            <?php foreach (RoutineController::LEVELS as $level): ?>
                <option value="<?php echo htmlspecialchars($level); ?>"
                    <?php echo htmlspecialchars(($old['level'] ?? '') === $level ? 'selected' : ''); ?>>
                    <?php echo htmlspecialchars(ucfirst($level)); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <span class="error-message"><?php echo htmlspecialchars($errors['level'] ?? ''); ?></span>
    </div>

    <div class="form-group">
        <label for="member_id">Miembro asignado</label>
        <select id="member_id" name="member_id">
            <option value="">General (sin asignar)</option>
            <?php foreach ($members as $member): ?>
                <option value="<?php echo htmlspecialchars($member['id']); ?>"
                    <?php echo htmlspecialchars((string) ($old['member_id'] ?? '') === (string) $member['id'] ? 'selected' : ''); ?>>
                    <?php echo htmlspecialchars($member['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <span class="error-message"><?php echo htmlspecialchars($errors['member_id'] ?? ''); ?></span>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="/index.php?controller=routine&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
