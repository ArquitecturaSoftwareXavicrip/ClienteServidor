<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Pruebas de integración contra PostgreSQL (ejecutadas cuando DB_TEST_ENABLED=true).
 */
final class DatabaseSchemaIntegrationTest extends TestCase
{
    private ?PDO $pdo = null;

    protected function setUp(): void
    {
        if (Env::get('DB_TEST_ENABLED', 'false') !== 'true') {
            self::markTestSkipped('Definir DB_TEST_ENABLED=true con PostgreSQL activo para ejecutar pruebas de BD.');
        }

        $this->pdo = Database::getInstance()->getConnection();
        $this->pdo->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->pdo instanceof PDO && $this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    public function testInstructorCrudAndClassRelationship(): void
    {
        $pdo = $this->pdo;
        if (!$pdo instanceof PDO) {
            self::fail('Conexión PDO no inicializada.');
        }

        $instructorModel = new Instructor($pdo);
        $classModel = new ClassModel($pdo);

        $instructorId = $instructorModel->create([
            'user_id' => null,
            'name' => 'Instructor Prueba',
            'email' => 'instructor.prueba@gimnasio.local',
            'phone' => '0991112222',
            'specialization' => 'Funcional',
            'hire_date' => '2026-01-10',
        ]);

        self::assertGreaterThan(0, $instructorId);

        $classId = $classModel->create([
            'name' => 'Entrenamiento Funcional Test',
            'instructor' => 'Instructor Prueba',
            'instructor_id' => $instructorId,
            'schedule_time' => '09:00',
            'schedule_days' => 'Lunes, Miércoles',
            'capacity' => 15,
            'description' => 'Clase de prueba de integración',
        ]);

        self::assertGreaterThan(0, $classId);

        $assigned = $classModel->getByInstructorId($instructorId);
        self::assertCount(1, $assigned);
        self::assertSame('Entrenamiento Funcional Test', $assigned[0]['name']);

        self::assertTrue($instructorModel->updateStatus($instructorId, 'inactive'));
        $updated = $instructorModel->getById($instructorId);
        self::assertIsArray($updated);
        self::assertSame('inactive', $updated['status']);
    }

    public function testPaymentCoverageCheckConstraintRejectsInvertedDates(): void
    {
        $pdo = $this->pdo;
        if (!$pdo instanceof PDO) {
            self::fail('Conexión PDO no inicializada.');
        }

        $memberModel = new Member($pdo);
        $memberId = $memberModel->create([
            'name' => 'Miembro Cobertura Test',
            'email' => 'cobertura.test@gimnasio.local',
            'phone' => null,
            'registration_date' => '2026-01-01',
        ]);

        $paymentModel = new Payment($pdo);
        $types = $paymentModel->getMembershipTypes();
        self::assertNotEmpty($types);

        $this->expectException(PDOException::class);
        $stmt = $pdo->prepare(
            'INSERT INTO payments (
                member_id, membership_type_id, amount, payment_date,
                coverage_start_date, coverage_end_date, payment_method
            ) VALUES (
                :member_id, :membership_type_id, :amount, :payment_date,
                :coverage_start_date, :coverage_end_date, :payment_method
            )'
        );
        $stmt->execute([
            'member_id' => $memberId,
            'membership_type_id' => (int) $types[0]['id'],
            'amount' => 50.00,
            'payment_date' => '2026-03-01',
            'coverage_start_date' => '2026-03-30',
            'coverage_end_date' => '2026-03-01',
            'payment_method' => 'cash',
        ]);
    }
}
