<?php

require_once __DIR__ . '/DatabaseTestCase.php';
require_once __DIR__ . '/../models/Service.php';
require_once __DIR__ . '/../models/Locker.php';
require_once __DIR__ . '/../models/Diet.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Payment.php';

/**
 * Reglas que garantiza el SERVIDOR de base de datos en los módulos nuevos.
 */
final class NewModulesDatabaseTest extends DatabaseTestCase
{
    private function memberId(string $email): int
    {
        return (int) $this->scalar("SELECT id FROM members WHERE email = '$email'");
    }

    public function testServiceContractsDoNotOverlap(): void
    {
        $model = new Service();
        $member = $this->memberId('juan.perez@email.com');
        $sauna = (int) $this->scalar("SELECT id FROM services WHERE name = 'Sauna'");

        $model->contract($member, $sauna, '2026-12-01', '2026-12-31');
        $this->assertSame('5.00', $this->scalar('SELECT price FROM member_services'));

        try {
            $model->contract($member, $sauna, '2026-12-15', '2027-01-15');
            $this->fail('Se permitió un contrato cruzado');
        } catch (DomainException $e) {
            $this->assertStringContainsString('ya tiene ese servicio', $e->getMessage());
        }

        $this->db->exec("UPDATE services SET status = 'inactive' WHERE name = 'Sauna'");
        $this->expectException(DomainException::class);
        $model->contract($member, $sauna, '2027-02-01', '2027-02-28');
    }

    public function testLockerHasOneActiveRental(): void
    {
        $model = new Locker();
        $juan = $this->memberId('juan.perez@email.com');
        $maria = $this->memberId('maria.garcia@email.com');
        $h1 = (int) $this->scalar("SELECT id FROM lockers WHERE code = 'H-01'");
        $h2 = (int) $this->scalar("SELECT id FROM lockers WHERE code = 'H-02'");

        $model->rent($h1, $juan, '2026-12-01', '2026-12-31');
        foreach ([[$h1, $maria, 'ocupado'], [$h2, $juan, 'ya tiene un casillero']] as [$locker, $member, $message]) {
            try {
                $model->rent($locker, $member, '2026-12-01', '2026-12-31');
                $this->fail('Se permitió un segundo alquiler activo');
            } catch (DomainException $e) {
                $this->assertStringContainsString($message, $e->getMessage());
            }
        }

        $this->assertTrue($model->release($h1));
        $model->rent($h1, $maria, '2026-12-01', '2026-12-31');
        $this->assertSame(2, (int) $this->scalar('SELECT COUNT(*) FROM locker_rentals'));
        $this->assertCount(4, $model->getAvailable());
    }

    public function testDietPlanAndAssignments(): void
    {
        $model = new Diet();
        $diet = $model->create(['name' => 'Definición', 'goal' => 'Bajar grasa', 'daily_calories' => 1800]);
        $model->setMeal($diet, 1, 'desayuno', 'Avena', 350);
        $model->setMeal($diet, 1, 'desayuno', 'Huevos con pan', 420);
        $model->setMeal($diet, 1, 'cena', 'Pollo y ensalada', 500);
        $model->copyDay($diet, 1, 2);

        $plan = $model->getPlan($diet);
        $this->assertSame('Huevos con pan', $plan[1]['desayuno']['description']);
        $this->assertCount(2, $plan[2]);

        $member = $this->memberId('juan.perez@email.com');
        $model->assign($diet, $member, '2026-12-01', '2026-12-31');
        $this->expectException(DomainException::class);
        $model->assign($diet, $member, '2026-12-31', '2027-01-31');
    }

    public function testUsersRolesAndLoginLog(): void
    {
        $model = new User();
        $admin = $model->findForLogin('ADMIN');
        $this->assertTrue(password_verify('Admin2026!', $admin['password_hash']), 'Administrador inicial');
        $this->assertTrue($admin['must_change_password']);

        $id = $model->create(['username' => 'ana', 'full_name' => 'Ana', 'password' => 'Gimnasio2026', 'role' => 'recepcion']);
        try {
            $model->create(['username' => 'Ana', 'full_name' => 'Otra', 'password' => 'Gimnasio2026', 'role' => 'entrenador']);
            $this->fail('Usuario repetido sin distinguir mayúsculas');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Ya existe', $e->getMessage());
        }

        // Cambiar contraseña o cerrar sesión invalida los tokens emitidos
        $version = (int) $model->getById($id)['token_version'];
        $model->setPassword($id, 'OtraClave2026', false);
        $model->revokeTokens($id);
        $this->assertSame($version + 2, (int) $model->getById($id)['token_version']);

        // Nunca queda el sistema sin administrador activo
        try {
            $model->update($admin['id'], ['full_name' => 'Administrador', 'role' => 'recepcion', 'active' => true]);
            $this->fail('Se quitó el único administrador');
        } catch (DomainException $e) {
            $this->assertStringContainsString('al menos un administrador', $e->getMessage());
        }
        $this->assertSame('admin', $model->getById($admin['id'])['role']);

        for ($i = 0; $i < 3; $i++) {
            $model->logAttempt(null, 'ana', false, 'Contraseña incorrecta', '10.0.0.1');
        }
        $model->logAttempt($id, 'ana', true, 'Ingreso correcto', '10.0.0.1');
        $this->assertSame(3, $model->recentFailures('ANA', 15));
        $this->assertCount(4, $model->getAccessLog());
    }

    /** CS-005: el monto del pago es el precio oficial, no lo que envía el CLIENTE */
    public function testPaymentAmountComesFromMembershipType(): void
    {
        $member = $this->memberId('juan.perez@email.com');
        $anual = (int) $this->scalar("SELECT id FROM membership_types WHERE name = 'Anual'");
        (new Payment())->create([
            'member_id' => $member, 'membership_type_id' => $anual, 'amount' => '0.01',
            'payment_date' => '2026-12-14', 'payment_method' => 'card', 'notes' => null,
        ]);
        $this->assertSame('500.00', $this->scalar('SELECT amount FROM payments'));

        $this->expectException(DomainException::class);
        (new Payment())->create(['member_id' => $member, 'membership_type_id' => 999, 'payment_date' => '2026-12-14', 'payment_method' => 'cash']);
    }

    public function testSaleDiscountsStockAndNeverGoesNegative(): void
    {
        $model = new Product();
        $guantes = (int) $this->scalar("SELECT id FROM products WHERE name = 'Guantes de entrenamiento'");

        $this->assertSame(36.0, $model->sell($guantes, null, 3));
        $this->assertSame(1, (int) $this->scalar("SELECT stock FROM products WHERE id = $guantes"));

        try {
            $model->sell($guantes, null, 2);
            $this->fail('Se vendió sin stock');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Stock insuficiente', $e->getMessage());
        }
        $this->assertSame(1, (int) $this->scalar("SELECT stock FROM products WHERE id = $guantes"));
        $this->assertSame(1, (int) $this->scalar('SELECT COUNT(*) FROM product_sales'));

        $model->restock($guantes, 10);
        $this->assertSame(11, (int) $this->scalar("SELECT stock FROM products WHERE id = $guantes"));
        $this->expectException(DomainException::class);
        $model->delete($guantes);
    }
}
