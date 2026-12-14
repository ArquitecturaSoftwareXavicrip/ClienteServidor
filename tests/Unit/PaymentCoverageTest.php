<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class PaymentCoverageTest extends TestCase
{
    public function testFirstPaymentStartsOnPaymentDate(): void
    {
        $period = Payment::calculateCoveragePeriod('2026-03-01', 30, null, null);

        self::assertSame('2026-03-01', $period['coverage_start_date']);
        self::assertSame('2026-03-30', $period['coverage_end_date']);
        self::assertFalse($period['is_early_renewal']);
    }

    public function testEarlyRenewalPreservesContinuityFromDayAfterCurrentEnd(): void
    {
        // Pago realizado el 2026-03-20 mientras cobertura actual vence el 2026-03-30
        $period = Payment::calculateCoveragePeriod('2026-03-20', 30, '2026-03-30', null);

        self::assertTrue($period['is_early_renewal']);
        self::assertSame('2026-03-31', $period['coverage_start_date']);
        self::assertSame('2026-04-29', $period['coverage_end_date']);
    }

    public function testEarlyRenewalRejectsOverlappingStartDate(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Payment::calculateCoveragePeriod('2026-03-20', 30, '2026-03-30', '2026-03-25');
    }

    public function testExpiredMembershipStartsOnNewPaymentDate(): void
    {
        $period = Payment::calculateCoveragePeriod('2026-04-10', 30, '2026-03-30', null);

        self::assertFalse($period['is_early_renewal']);
        self::assertSame('2026-04-10', $period['coverage_start_date']);
        self::assertSame('2026-05-09', $period['coverage_end_date']);
    }

    public function testCoverageStatusClassification(): void
    {
        self::assertSame('active', Payment::coverageStatus('2026-03-01', '2026-03-30', '2026-03-15'));
        self::assertSame('upcoming', Payment::coverageStatus('2026-03-31', '2026-04-29', '2026-03-15'));
        self::assertSame('expired', Payment::coverageStatus('2026-01-01', '2026-01-30', '2026-03-15'));
        self::assertSame('review_required', Payment::coverageStatus(null, null, '2026-03-15'));
    }
}
