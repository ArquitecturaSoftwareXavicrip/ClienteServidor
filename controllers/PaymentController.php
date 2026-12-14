<?php

declare(strict_types=1);

/**
 * Controlador de Pagos de Membresías con cobertura y renovaciones anticipadas (ADR-004).
 */
class PaymentController
{
    private Payment $paymentModel;
    private Member $memberModel;

    public function __construct(?Payment $paymentModel = null, ?Member $memberModel = null)
    {
        $this->paymentModel = $paymentModel ?? new Payment();
        $this->memberModel = $memberModel ?? new Member();
    }

    /**
     * Lista historial de pagos, estado de vigencia y alertas de revisión manual.
     */
    public function index(): void
    {
        Auth::requirePermission('payment', 'index');

        $selectedMemberId = Validator::positiveInt($_GET['member_id'] ?? null);
        $members = $this->memberModel->getAll();
        $paymentsRequiringReview = $this->paymentModel->getPaymentsRequiringManualReview();

        if ($selectedMemberId !== null) {
            $payments = $this->paymentModel->getByMemberId($selectedMemberId);
            $selectedMember = $this->memberModel->getById($selectedMemberId);
            $activeCoverage = $this->paymentModel->getActiveCoverage($selectedMemberId);
        } else {
            $payments = $this->paymentModel->getAll();
            $selectedMember = null;
            $activeCoverage = null;
        }

        require __DIR__ . '/../views/payments/index.php';
    }

    /**
     * Muestra el formulario para registrar un pago de membresía.
     */
    public function create(): void
    {
        Auth::requirePermission('payment', 'create');

        $members = $this->memberModel->getAll();
        $membershipTypes = $this->paymentModel->getMembershipTypes();
        $errors = [];
        $formData = [
            'member_id' => Validator::trimmedString($_GET['member_id'] ?? ''),
            'membership_type_id' => '',
            'amount' => '',
            'payment_date' => date('Y-m-d'),
            'coverage_start_date' => '',
            'payment_method' => 'cash',
            'notes' => '',
        ];

        require __DIR__ . '/../views/payments/create.php';
    }

    /**
     * Registra un pago de membresía validando continuidad de cobertura (POST + CSRF).
     */
    public function store(): void
    {
        Auth::requirePermission('payment', 'store');
        Security::requirePostAndCsrf();

        $formData = [
            'member_id' => Validator::trimmedString($_POST['member_id'] ?? ''),
            'membership_type_id' => Validator::trimmedString($_POST['membership_type_id'] ?? ''),
            'amount' => Validator::trimmedString($_POST['amount'] ?? ''),
            'payment_date' => Validator::trimmedString($_POST['payment_date'] ?? ''),
            'coverage_start_date' => Validator::trimmedString($_POST['coverage_start_date'] ?? ''),
            'payment_method' => Validator::trimmedString($_POST['payment_method'] ?? 'cash'),
            'notes' => Validator::trimmedString($_POST['notes'] ?? ''),
        ];

        [$errors, $sanitized, $isEarlyRenewal] = $this->validateAndPrepare($formData);

        if (empty($errors) && $sanitized !== null) {
            $this->paymentModel->create($sanitized);
            $msg = 'Pago registrado exitosamente. Cobertura: '
                . $sanitized['coverage_start_date'] . ' al ' . $sanitized['coverage_end_date'] . '.';
            if ($isEarlyRenewal) {
                $msg .= ' (Renovación anticipada aplicada con continuidad.)';
            }
            Security::setFlash('success', $msg);
            Security::redirect('/index.php?controller=payment&action=index');
        }

        $members = $this->memberModel->getAll();
        $membershipTypes = $this->paymentModel->getMembershipTypes();
        require __DIR__ . '/../views/payments/create.php';
    }

    /**
     * Valida datos del pago y calcula las fechas de cobertura conforme a ADR-004.
     *
     * @param array<string, mixed> $data
     * @return array{
     *     0: array<string, string>,
     *     1: ?array{
     *         member_id: int,
     *         membership_type_id: int,
     *         amount: float,
     *         payment_date: string,
     *         coverage_start_date: string,
     *         coverage_end_date: string,
     *         payment_method: string,
     *         notes: ?string
     *     },
     *     2: bool
     * }
     */
    private function validateAndPrepare(array $data): array
    {
        $errors = [];
        $isEarlyRenewal = false;

        $memberId = Validator::positiveInt($data['member_id'] ?? null);
        if ($memberId === null) {
            $errors['member_id'] = 'Debe seleccionar un miembro válido.';
        } else {
            $member = $this->memberModel->getById($memberId);
            if (!is_array($member)) {
                $errors['member_id'] = 'El miembro seleccionado no existe.';
            }
        }

        $membershipTypeId = Validator::positiveInt($data['membership_type_id'] ?? null);
        $durationDays = null;
        if ($membershipTypeId === null) {
            $errors['membership_type_id'] = 'Debe seleccionar un tipo de membresía válido.';
        } else {
            $membershipType = $this->paymentModel->getMembershipTypeById($membershipTypeId);
            if (!is_array($membershipType)) {
                $errors['membership_type_id'] = 'El tipo de membresía seleccionado no existe.';
            } else {
                $durationDays = (int) $membershipType['duration_days'];
            }
        }

        $amount = Validator::positiveDecimal($data['amount'] ?? null);
        if ($amount === null) {
            $errors['amount'] = 'El monto debe ser un número mayor a 0 (máximo 2 decimales).';
        }

        $paymentDate = (string) ($data['payment_date'] ?? '');
        if (!Validator::isValidDate($paymentDate)) {
            $errors['payment_date'] = 'La fecha de pago es requerida (formato YYYY-MM-DD).';
        }

        $paymentMethod = (string) ($data['payment_method'] ?? '');
        if (!Validator::inWhitelist($paymentMethod, ['cash', 'card', 'transfer'])) {
            $errors['payment_method'] = 'El método de pago seleccionado no es válido.';
        }

        $notes = (string) ($data['notes'] ?? '');
        if (strlen($notes) > 1000) {
            $errors['notes'] = 'Las notas no pueden superar los 1000 caracteres.';
        }

        $requestedStart = (string) ($data['coverage_start_date'] ?? '');
        $coverageStart = null;
        $coverageEnd = null;

        if (empty($errors) && $memberId !== null && $durationDays !== null) {
            $latestEnd = $this->paymentModel->getLatestCoverageEndDate($memberId);
            try {
                $period = Payment::calculateCoveragePeriod(
                    $paymentDate,
                    $durationDays,
                    $latestEnd,
                    $requestedStart !== '' ? $requestedStart : null
                );
                $coverageStart = $period['coverage_start_date'];
                $coverageEnd = $period['coverage_end_date'];
                $isEarlyRenewal = $period['is_early_renewal'];
            } catch (InvalidArgumentException $e) {
                $errors['coverage_start_date'] = $e->getMessage();
            }
        }

        if (
            !empty($errors)
            || $memberId === null
            || $membershipTypeId === null
            || $amount === null
            || $coverageStart === null
            || $coverageEnd === null
        ) {
            return [$errors, null, false];
        }

        return [
            [],
            [
                'member_id' => $memberId,
                'membership_type_id' => $membershipTypeId,
                'amount' => $amount,
                'payment_date' => $paymentDate,
                'coverage_start_date' => $coverageStart,
                'coverage_end_date' => $coverageEnd,
                'payment_method' => $paymentMethod,
                'notes' => $notes,
            ],
            $isEarlyRenewal,
        ];
    }
}
