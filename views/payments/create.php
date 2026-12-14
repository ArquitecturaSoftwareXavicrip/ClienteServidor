<?php
require __DIR__ . '/../layouts/header.php';
?>

<h2>Registrar Nuevo Pago de Membresía</h2>

<form method="POST" action="/index.php?controller=payment&amp;action=store" class="form">
    <?php echo Security::csrfField(); ?>

    <div class="form-group">
        <label for="member_id">Miembro <span aria-hidden="true">*</span></label>
        <select id="member_id"
                name="member_id"
                required
                class="<?php echo isset($errors['member_id']) ? 'error' : ''; ?>">
            <option value="">Seleccione un miembro</option>
            <?php foreach ($members as $member): ?>
                <option value="<?php echo Security::e($member['id']); ?>"
                        data-latest-end="<?php echo Security::e($member['latest_coverage_end'] ?? ''); ?>"
                        <?php echo (string) ($formData['member_id'] ?? '') === (string) $member['id'] ? 'selected' : ''; ?>>
                    <?php
                    $label = (string) $member['name'] . ' — ' . (string) $member['email'];
                    if (!empty($member['latest_coverage_end'])) {
                        $label .= ' (cobertura hasta ' . (string) $member['latest_coverage_end'] . ')';
                    }
                    echo Security::e($label);
                    ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['member_id'])): ?>
            <span class="error-message"><?php echo Security::e($errors['member_id']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="membership_type_id">Tipo de Membresía <span aria-hidden="true">*</span></label>
        <select id="membership_type_id"
                name="membership_type_id"
                required
                class="<?php echo isset($errors['membership_type_id']) ? 'error' : ''; ?>">
            <option value="">Seleccione un tipo</option>
            <?php foreach ($membershipTypes as $type): ?>
                <option value="<?php echo Security::e($type['id']); ?>"
                        data-price="<?php echo Security::e($type['price']); ?>"
                        data-duration="<?php echo Security::e($type['duration_days']); ?>"
                        <?php echo (string) ($formData['membership_type_id'] ?? '') === (string) $type['id'] ? 'selected' : ''; ?>>
                    <?php
                    echo Security::e(
                        (string) $type['name'] . ' — $' . number_format((float) $type['price'], 2)
                        . ' (' . (string) $type['duration_days'] . ' días)'
                    );
                    ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['membership_type_id'])): ?>
            <span class="error-message"><?php echo Security::e($errors['membership_type_id']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="amount">Monto <span aria-hidden="true">*</span></label>
        <input type="number"
               id="amount"
               name="amount"
               step="0.01"
               min="0.01"
               required
               value="<?php echo Security::e($formData['amount'] ?? ''); ?>"
               class="<?php echo isset($errors['amount']) ? 'error' : ''; ?>">
        <?php if (isset($errors['amount'])): ?>
            <span class="error-message"><?php echo Security::e($errors['amount']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="payment_date">Fecha de Pago <span aria-hidden="true">*</span></label>
        <input type="date"
               id="payment_date"
               name="payment_date"
               required
               value="<?php echo Security::e($formData['payment_date'] ?? date('Y-m-d')); ?>"
               class="<?php echo isset($errors['payment_date']) ? 'error' : ''; ?>">
        <?php if (isset($errors['payment_date'])): ?>
            <span class="error-message"><?php echo Security::e($errors['payment_date']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="coverage_start_date">Fecha de Inicio de Cobertura (opcional)</label>
        <input type="date"
               id="coverage_start_date"
               name="coverage_start_date"
               aria-describedby="coverage-help"
               value="<?php echo Security::e($formData['coverage_start_date'] ?? ''); ?>"
               class="<?php echo isset($errors['coverage_start_date']) ? 'error' : ''; ?>">
        <span id="coverage-help" class="form-hint">
            Si se deja vacío, el servidor calcula automáticamente el inicio continuo: el día siguiente al fin de la
            cobertura vigente en renovaciones anticipadas, o la fecha de pago en caso contrario.
        </span>
        <?php if (isset($errors['coverage_start_date'])): ?>
            <span class="error-message"><?php echo Security::e($errors['coverage_start_date']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="payment_method">Método de Pago <span aria-hidden="true">*</span></label>
        <select id="payment_method"
                name="payment_method"
                required
                class="<?php echo isset($errors['payment_method']) ? 'error' : ''; ?>">
            <option value="cash" <?php echo ($formData['payment_method'] ?? 'cash') === 'cash' ? 'selected' : ''; ?>>Efectivo</option>
            <option value="card" <?php echo ($formData['payment_method'] ?? '') === 'card' ? 'selected' : ''; ?>>Tarjeta</option>
            <option value="transfer" <?php echo ($formData['payment_method'] ?? '') === 'transfer' ? 'selected' : ''; ?>>Transferencia</option>
        </select>
        <?php if (isset($errors['payment_method'])): ?>
            <span class="error-message"><?php echo Security::e($errors['payment_method']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="notes">Notas</label>
        <textarea id="notes" name="notes" rows="3" maxlength="1000"><?php echo Security::e($formData['notes'] ?? ''); ?></textarea>
        <?php if (isset($errors['notes'])): ?>
            <span class="error-message"><?php echo Security::e($errors['notes']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Registrar pago</button>
        <a href="/index.php?controller=payment&amp;action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
