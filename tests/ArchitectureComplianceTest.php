<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../controllers/MemberController.php';
require_once __DIR__ . '/../controllers/ClassController.php';
require_once __DIR__ . '/../controllers/PaymentController.php';
require_once __DIR__ . '/../config/AppLog.php';

/**
 * Pruebas de cumplimiento de los ADR que no necesitan base de datos:
 * CS-005 (el SERVIDOR valida Miembros, Clases y Pagos), CS-002/CS-004 (sin sesiones ni GET que cambien datos)
 * y ADR-09 (identificador de petición).
 */
final class ArchitectureComplianceTest extends TestCase
{
    public function testMemberValidation(): void
    {
        $valid = ['name' => 'Ana', 'email' => 'ana@test.com', 'phone' => '', 'registration_date' => '2026-12-01'];
        [$data, $errors] = MemberController::validateMember($valid, false);
        $this->assertSame([], $errors);
        $this->assertSame('active', $data['status']);
        $this->assertNull($data['phone']);

        $bad = ['name' => '', 'email' => 'no-es-email', 'phone' => '<script>', 'registration_date' => '2026-02-30', 'status' => 'root'];
        [, $errors] = MemberController::validateMember($bad, true);
        $this->assertSame(['name', 'email', 'phone', 'registration_date', 'status'], array_keys($errors));
    }

    public function testClassValidation(): void
    {
        $valid = ['name' => 'Yoga', 'instructor' => 'Ana', 'schedule_time' => '07:30', 'schedule_days' => 'Lunes', 'capacity' => '20'];
        [$data, $errors] = ClassController::validateClass($valid);
        $this->assertSame([], $errors);
        $this->assertSame(20, $data['capacity']);

        [, $errors] = ClassController::validateClass(['schedule_time' => '25:00', 'capacity' => '0']);
        $this->assertSame(['name', 'instructor', 'schedule_time', 'schedule_days', 'capacity'], array_keys($errors));
    }

    public function testPaymentAmountIsNotTakenFromClient(): void
    {
        $input = ['member_id' => '1', 'membership_type_id' => '2', 'payment_date' => '2026-12-14',
            'payment_method' => 'card', 'amount' => '0.01'];
        [$data, $errors] = PaymentController::validatePayment($input);
        $this->assertSame([], $errors);
        $this->assertArrayNotHasKey('amount', $data, 'El monto lo decide el SERVIDOR');

        [, $errors] = PaymentController::validatePayment(['payment_method' => 'bitcoin', 'payment_date' => 'ayer']);
        $this->assertSame(['member_id', 'membership_type_id', 'payment_date', 'payment_method'], array_keys($errors));
    }

    public function testRequestIdIsValidatedOrGenerated(): void
    {
        $_SERVER['HTTP_X_REQUEST_ID'] = 'abc"; rm -rf';
        $id = AppLog::requestId();
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $id, 'Un ID inválido se reemplaza');
        $this->assertSame($id, AppLog::requestId(), 'El mismo ID durante toda la petición');
    }

    /** CS-004: ningún archivo PHP usa sesiones del SERVIDOR. CS-002: ninguna vista borra con GET. */
    public function testNoServerSessionsAndNoGetDeletes(): void
    {
        $root = dirname(__DIR__);
        $files = array_merge(
            glob($root . '/{config,models,controllers,public}/*.php', GLOB_BRACE),
            glob($root . '/views/*/*.php')
        );
        $this->assertNotEmpty($files);
        foreach ($files as $file) {
            $code = file_get_contents($file);
            $this->assertDoesNotMatchRegularExpression('/session_start\s*\(|\$_SESSION/', $code, $file);
            $this->assertDoesNotMatchRegularExpression('/href="[^"]*action=(delete|remove|release|cancel)/', $code, $file);
        }
    }
}
