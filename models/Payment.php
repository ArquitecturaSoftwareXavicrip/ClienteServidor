<?php

declare(strict_types=1);

/**
 * Modelo de Pago de Membresía con gestión de fechas de cobertura (ADR-004).
 *
 * Decisión financiera: esta tabla gestiona exclusivamente pagos de membresía.
 */
class Payment
{
    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    /**
     * Obtiene todos los pagos con datos de miembro, tipo de membresía y fechas de cobertura.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        $sql = 'SELECT p.*,
                       m.name AS member_name,
                       m.email AS member_email,
                       mt.name AS membership_type_name,
                       mt.price AS membership_price,
                       mt.duration_days AS membership_duration_days
                FROM payments p
                INNER JOIN members m ON p.member_id = m.id
                INNER JOIN membership_types mt ON p.membership_type_id = mt.id
                ORDER BY p.payment_date DESC, p.coverage_end_date DESC NULLS LAST, p.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Obtiene un pago por ID.
     *
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $sql = 'SELECT p.*,
                       m.name AS member_name,
                       m.email AS member_email,
                       mt.name AS membership_type_name,
                       mt.duration_days AS membership_duration_days
                FROM payments p
                INNER JOIN members m ON p.member_id = m.id
                INNER JOIN membership_types mt ON p.membership_type_id = mt.id
                WHERE p.id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Obtiene el historial de pagos de un miembro.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getByMemberId(int $memberId): array
    {
        $sql = 'SELECT p.*,
                       mt.name AS membership_type_name,
                       mt.price AS membership_price,
                       mt.duration_days AS membership_duration_days
                FROM payments p
                INNER JOIN membership_types mt ON p.membership_type_id = mt.id
                WHERE p.member_id = :member_id
                ORDER BY p.coverage_end_date DESC NULLS LAST, p.payment_date DESC, p.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['member_id' => $memberId]);

        return $stmt->fetchAll();
    }

    /**
     * Obtiene todos los tipos de membresía ordenados por precio.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getMembershipTypes(): array
    {
        $stmt = $this->db->prepare('SELECT * FROM membership_types ORDER BY price ASC, id ASC');
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Obtiene un tipo de membresía por ID.
     *
     * @return array<string, mixed>|false
     */
    public function getMembershipTypeById(int $id)
    {
        $stmt = $this->db->prepare('SELECT * FROM membership_types WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Obtiene la fecha más reciente de fin de cobertura registrada para un miembro.
     */
    public function getLatestCoverageEndDate(int $memberId): ?string
    {
        $sql = 'SELECT MAX(coverage_end_date)
                FROM payments
                WHERE member_id = :member_id
                  AND coverage_end_date IS NOT NULL';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['member_id' => $memberId]);
        $result = $stmt->fetchColumn();

        if (!is_string($result) || $result === '') {
            return null;
        }

        return $result;
    }

    /**
     * Consulta si el miembro tiene una membresía vigente en la fecha indicada (default: hoy).
     *
     * @return array<string, mixed>|false
     */
    public function getActiveCoverage(int $memberId, ?string $referenceDate = null)
    {
        $date = $referenceDate ?? date('Y-m-d');
        $sql = 'SELECT p.*, mt.name AS membership_type_name
                FROM payments p
                INNER JOIN membership_types mt ON p.membership_type_id = mt.id
                WHERE p.member_id = :member_id
                  AND p.coverage_start_date IS NOT NULL
                  AND p.coverage_end_date IS NOT NULL
                  AND :ref_date BETWEEN p.coverage_start_date AND p.coverage_end_date
                ORDER BY p.coverage_end_date DESC, p.id DESC
                LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'member_id' => $memberId,
            'ref_date' => $date,
        ]);

        return $stmt->fetch();
    }

    /**
     * Obtiene pagos históricos sin fechas de cobertura completas que requieren revisión manual.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getPaymentsRequiringManualReview(): array
    {
        $sql = 'SELECT p.id, p.member_id, m.name AS member_name, p.payment_date, p.amount
                FROM payments p
                INNER JOIN members m ON m.id = p.member_id
                WHERE p.coverage_start_date IS NULL OR p.coverage_end_date IS NULL
                ORDER BY p.id ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Calcula y valida el período de cobertura respetando continuidad ante renovaciones anticipadas.
     *
     * Reglas (ADR-004):
     * - Si existe una cobertura vigente/futura (latestCoverageEnd >= paymentDate), el mínimo
     *   inicio válido es latestCoverageEnd + 1 día (renovación anticipada continua sin solape).
     * - En caso contrario, el inicio por defecto coincide con paymentDate.
     * - La duración cubre exactamente durationDays días calendario inclusivos:
     *   coverage_end_date = coverage_start_date + (durationDays - 1) días.
     *
     * @return array{
     *     coverage_start_date: string,
     *     coverage_end_date: string,
     *     min_start_date: string,
     *     is_early_renewal: bool
     * }
     * @throws InvalidArgumentException Si la fecha solicitada es inválida o se solapa con cobertura vigente.
     */
    public static function calculateCoveragePeriod(
        string $paymentDate,
        int $durationDays,
        ?string $latestCoverageEnd = null,
        ?string $requestedStartDate = null
    ): array {
        if (!Validator::isValidDate($paymentDate)) {
            throw new InvalidArgumentException('La fecha de pago no tiene un formato válido.');
        }

        if ($durationDays <= 0) {
            throw new InvalidArgumentException('La duración de la membresía debe ser mayor a 0 días.');
        }

        $isEarlyRenewal = false;
        $minStartDate = $paymentDate;

        if ($latestCoverageEnd !== null && Validator::isValidDate($latestCoverageEnd)) {
            if ($latestCoverageEnd >= $paymentDate) {
                $isEarlyRenewal = true;
                $nextDay = (new DateTimeImmutable($latestCoverageEnd))->add(new DateInterval('P1D'));
                $minStartDate = $nextDay->format('Y-m-d');
            }
        }

        $coverageStart = $minStartDate;
        if ($requestedStartDate !== null && $requestedStartDate !== '') {
            if (!Validator::isValidDate($requestedStartDate)) {
                throw new InvalidArgumentException('La fecha de inicio de cobertura no tiene un formato válido.');
            }

            if ($isEarlyRenewal && $requestedStartDate < $minStartDate) {
                throw new InvalidArgumentException(
                    'Renovación anticipada: la fecha de inicio de cobertura no puede ser anterior al '
                    . $minStartDate . ' para preservar la continuidad sin solapamiento.'
                );
            }

            $coverageStart = $requestedStartDate;
        }

        $startObj = new DateTimeImmutable($coverageStart);
        $endDateObj = $durationDays > 1
            ? $startObj->add(new DateInterval('P' . ($durationDays - 1) . 'D'))
            : $startObj;

        return [
            'coverage_start_date' => $coverageStart,
            'coverage_end_date' => $endDateObj->format('Y-m-d'),
            'min_start_date' => $minStartDate,
            'is_early_renewal' => $isEarlyRenewal,
        ];
    }

    /**
     * Registra un nuevo pago de membresía y sus fechas de cobertura dentro de una transacción.
     *
     * @param array{
     *     member_id: int,
     *     membership_type_id: int,
     *     amount: float,
     *     payment_date: string,
     *     coverage_start_date: string,
     *     coverage_end_date: string,
     *     payment_method: string,
     *     notes: ?string
     * } $data
     */
    public function create(array $data): int
    {
        $this->db->beginTransaction();

        try {
            $sql = 'INSERT INTO payments (
                        member_id, membership_type_id, amount, payment_date,
                        coverage_start_date, coverage_end_date, payment_method, notes
                    ) VALUES (
                        :member_id, :membership_type_id, :amount, :payment_date,
                        :coverage_start_date, :coverage_end_date, :payment_method, :notes
                    )';
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'member_id' => $data['member_id'],
                'membership_type_id' => $data['membership_type_id'],
                'amount' => $data['amount'],
                'payment_date' => $data['payment_date'],
                'coverage_start_date' => $data['coverage_start_date'],
                'coverage_end_date' => $data['coverage_end_date'],
                'payment_method' => $data['payment_method'],
                'notes' => $data['notes'] !== '' ? $data['notes'] : null,
            ]);

            $id = (int) $this->db->lastInsertId();
            $this->db->commit();

            return $id;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Determina el estado de vigencia textual de un período de cobertura.
     */
    public static function coverageStatus(?string $startDate, ?string $endDate, ?string $today = null): string
    {
        if ($startDate === null || $endDate === null || $startDate === '' || $endDate === '') {
            return 'review_required';
        }

        $ref = $today ?? date('Y-m-d');
        if ($ref < $startDate) {
            return 'upcoming';
        }
        if ($ref > $endDate) {
            return 'expired';
        }

        return 'active';
    }
}
