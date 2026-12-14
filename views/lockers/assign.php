<?php
/**
 * Vista: Asignar Casillero
 *
 * CLIENTE: Formulario para elegir el miembro que recibirá el casillero.
 * El SERVIDOR vuelve a validar miembro y disponibilidad al recibir el envío.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Asignar Casillero</h2>

<p>
    Casillero <strong><?php echo htmlspecialchars((string) $locker['locker_number'], ENT_QUOTES, 'UTF-8'); ?></strong>
    — <?php echo htmlspecialchars((string) $locker['location'], ENT_QUOTES, 'UTF-8'); ?>
</p>

<?php if (empty($members)): ?>
    <div class="empty-state">
        <p>No hay miembros activos sin casillero para asignar.</p>
        <a href="/index.php?controller=locker&action=index" class="btn btn-secondary">Volver</a>
    </div>
<?php else: ?>
    <form method="POST" action="/index.php?controller=locker&action=storeAssignment" class="form">
        <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $locker['id'], ENT_QUOTES, 'UTF-8'); ?>">

        <div class="form-group">
            <label for="member_id">Miembro *</label>
            <select id="member_id" name="member_id" required
                    class="<?php if (isset($errors['member_id'])): ?>error<?php endif; ?>">
                <option value="">Seleccione un miembro</option>
                <?php foreach ($members as $member): ?>
                    <option value="<?php echo htmlspecialchars((string) $member['id'], ENT_QUOTES, 'UTF-8'); ?>"
                            <?php if ((string) ($memberId ?? '') === (string) $member['id']): ?>selected<?php endif; ?>>
                        <?php echo htmlspecialchars($member['name'] . ' - ' . $member['email'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['member_id'])): ?>
                <span class="error-message"><?php echo htmlspecialchars($errors['member_id'], ENT_QUOTES, 'UTF-8'); ?></span>
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Asignar</button>
            <a href="/index.php?controller=locker&action=index" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
