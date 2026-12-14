<?php
require __DIR__ . '/../layouts/header.php';
$canCreate = Auth::can('payment', 'create');
?>

<h2>Gestión de Pagos de Membresías</h2>

<div class="actions actions-between">
    <?php if ($canCreate): ?>
        <a href="/index.php?controller=payment&amp;action=create" class="btn btn-primary">+ Registrar Pago</a>
    <?php endif; ?>

    <search>
        <form method="GET" action="/index.php" class="filter-form">
            <input type="hidden" name="controller" value="payment">
            <input type="hidden" name="action" value="index">
            <label for="member_filter">Filtrar por miembro:</label>
            <select id="member_filter" name="member_id">
                <option value="">Todos los miembros</option>
                <?php foreach ($members as $m): ?>
                    <option value="<?php echo Security::e($m['id']); ?>"
                            <?php echo ($selectedMemberId ?? null) === (int) $m['id'] ? 'selected' : ''; ?>>
                        <?php echo Security::e($m['name'] . ' (' . $m['email'] . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-sm btn-secondary">Filtrar</button>
        </form>
    </search>
</div>

<?php if (!empty($paymentsRequiringReview)): ?>
    <div class="alert alert-warning" role="status">
        Atención: existen <?php echo Security::e(count($paymentsRequiringReview)); ?> pago(s) histórico(s) sin fechas
        de cobertura completas que requieren revisión manual (IDs:
        <?php
        $ids = array_map(static fn (array $row): string => (string) $row['id'], $paymentsRequiringReview);
        echo Security::e(implode(', ', $ids));
        ?>).
    </div>
<?php endif; ?>

<?php if (is_array($selectedMember ?? null)): ?>
    <div class="alert <?php echo is_array($activeCoverage ?? null) ? 'alert-success' : 'alert-warning'; ?>">
        <strong>Miembro: <?php echo Security::e($selectedMember['name']); ?></strong> —
        <?php if (is_array($activeCoverage ?? null)): ?>
            Membresía vigente (<?php echo Security::e($activeCoverage['membership_type_name']); ?>)
            del <?php echo Security::e($activeCoverage['coverage_start_date']); ?>
            al <?php echo Security::e($activeCoverage['coverage_end_date']); ?>.
        <?php else: ?>
            Sin cobertura de membresía vigente a la fecha actual.
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Miembro</th>
                <th>Tipo Membresía</th>
                <th>Monto</th>
                <th>Fecha Pago</th>
                <th>Inicio Cobertura</th>
                <th>Fin Cobertura</th>
                <th>Vigencia</th>
                <th>Método</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($payments)): ?>
                <tr>
                    <td colspan="9" class="text-center">No hay pagos registrados</td>
                </tr>
            <?php else: ?>
                <?php foreach ($payments as $payment): ?>
                    <?php
                    $covStatus = Payment::coverageStatus(
                        isset($payment['coverage_start_date']) ? (string) $payment['coverage_start_date'] : null,
                        isset($payment['coverage_end_date']) ? (string) $payment['coverage_end_date'] : null
                    );
                    $statusLabels = [
                        'active' => ['Vigente', 'badge-success'],
                        'upcoming' => ['Renovación programada', 'badge-info'],
                        'expired' => ['Vencida', 'badge-warning'],
                        'review_required' => ['Revisión manual', 'badge-danger'],
                    ];
                    [$statusText, $statusClass] = $statusLabels[$covStatus] ?? ['Desconocido', 'badge-warning'];
                    ?>
                    <tr>
                        <td><?php echo Security::e($payment['id']); ?></td>
                        <td>
                            <?php
                            $memberDisplay = $payment['member_name']
                                ?? (is_array($selectedMember ?? null) ? $selectedMember['name'] : '-');
                            echo Security::e($memberDisplay);
                            ?>
                        </td>
                        <td><?php echo Security::e($payment['membership_type_name']); ?></td>
                        <td>$<?php echo Security::e(number_format((float) $payment['amount'], 2)); ?></td>
                        <td><?php echo Security::e($payment['payment_date']); ?></td>
                        <td><?php echo Security::e($payment['coverage_start_date'] ?? 'Pendiente'); ?></td>
                        <td><?php echo Security::e($payment['coverage_end_date'] ?? 'Pendiente'); ?></td>
                        <td>
                            <span class="badge <?php echo Security::e($statusClass); ?>">
                                <?php echo Security::e($statusText); ?>
                            </span>
                        </td>
                        <td><?php echo Security::e($payment['payment_method']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
