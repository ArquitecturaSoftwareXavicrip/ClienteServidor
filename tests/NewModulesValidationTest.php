<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../controllers/ServiceController.php';
require_once __DIR__ . '/../controllers/LockerController.php';
require_once __DIR__ . '/../controllers/DietController.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/UserController.php';
require_once __DIR__ . '/../config/Permissions.php';
require_once __DIR__ . '/../config/Token.php';
require_once __DIR__ . '/../controllers/ProductController.php';

/**
 * Validaciones del SERVIDOR de los módulos Servicios, Casilleros, Alimentación, Accesos y Productos.
 * No necesitan base de datos.
 */
final class NewModulesValidationTest extends TestCase
{
    public function testDatesAndMoney(): void
    {
        $this->assertTrue(SecureController::isDate('2026-02-28'));
        $this->assertFalse(SecureController::isDate('2026-02-30'));
        $this->assertFalse(SecureController::isDate(['2026-01-01']));
        $this->assertSame(12.5, SecureController::toMoney('12.50', 0, 100));
        $this->assertNull(SecureController::toMoney('-1', 0, 100));
        $this->assertNull(SecureController::toMoney('1e3', 0, 10000));
        $this->assertNull(SecureController::toMoney('3.999', 0, 100));
    }

    public function testService(): void
    {
        $valid = ['name' => 'Sauna', 'price' => '5', 'duration_minutes' => '', 'status' => 'active'];
        [$data, $errors] = ServiceController::readService($valid);
        $this->assertSame([], $errors);
        $this->assertNull($data['duration_minutes']);

        [, $errors] = ServiceController::readService(['name' => ' ', 'price' => 'abc', 'duration_minutes' => '0', 'status' => 'x']);
        $this->assertSame(['name', 'price', 'duration_minutes', 'status'], array_keys($errors));

        $contract = ['member_id' => '1', 'service_id' => '2', 'start_date' => '2026-12-10', 'end_date' => '2026-12-01'];
        $this->assertArrayHasKey('dates', ServiceController::validateContract($contract));
    }

    public function testLocker(): void
    {
        [$data, $errors] = LockerController::readLocker(['code' => ' h-10 ', 'zone' => 'hombres', 'size' => 'grande', 'monthly_price' => '8']);
        $this->assertSame([], $errors);
        $this->assertSame('H-10', $data['code']);
        $this->assertFalse($data['under_maintenance']);

        [, $errors] = LockerController::readLocker(['code' => "A'1", 'zone' => 'vip', 'size' => 'xl', 'monthly_price' => '']);
        $this->assertSame(['code', 'zone', 'size', 'monthly_price'], array_keys($errors));
    }

    public function testDietMealAndTotals(): void
    {
        [$meal, $errors] = DietController::readMeal(['day' => '3', 'meal' => 'cena', 'description' => 'Pescado', 'calories' => '']);
        $this->assertSame([], $errors);
        $this->assertNull($meal['calories']);

        [, $errors] = DietController::readMeal(['day' => '8', 'meal' => 'brunch', 'description' => '', 'calories' => '4000']);
        $this->assertSame(['day', 'meal', 'description', 'calories'], array_keys($errors));

        $plan = [1 => ['desayuno' => ['calories' => 400], 'cena' => ['calories' => null]], 2 => ['almuerzo' => ['calories' => 700]]];
        $this->assertSame([1 => 400, 2 => 700, 3 => 0, 4 => 0, 5 => 0, 6 => 0, 7 => 0], DietController::dailyTotals($plan));
    }

    public function testRolePermissions(): void
    {
        $this->assertTrue(Permissions::can('admin', 'user'));
        $this->assertTrue(Permissions::can('recepcion', 'payment'));
        $this->assertFalse(Permissions::can('recepcion', 'user'));
        $this->assertFalse(Permissions::can('recepcion', 'diet'));
        $this->assertTrue(Permissions::can('entrenador', 'diet'));
        $this->assertFalse(Permissions::can('entrenador', 'payment'));
        $this->assertFalse(Permissions::can('desconocido', 'member'));
        $this->assertTrue(Permissions::can(null, 'auth'), 'El login es público');
        $this->assertSame('routine', Permissions::home('entrenador'));
    }

    public function testPasswordPolicyAndUserForm(): void
    {
        $this->assertNull(AuthController::passwordError('Gimnasio2026'));
        $this->assertNotNull(AuthController::passwordError('corta1'));
        $this->assertNotNull(AuthController::passwordError('soloLetrasLargas'));
        $this->assertNotNull(AuthController::passwordError(['Gimnasio2026']));

        $valid = ['username' => 'ana.recepcion', 'full_name' => 'Ana', 'role' => 'recepcion', 'password' => 'Gimnasio2026'];
        [$data, $errors] = UserController::readUser($valid, true);
        $this->assertSame([], $errors);
        $this->assertTrue($data['active']);

        [, $errors] = UserController::readUser(['username' => "a'; --", 'full_name' => '', 'role' => 'root', 'password' => ''], true);
        $this->assertSame(['username', 'full_name', 'role', 'password'], array_keys($errors));

        [, $errors] = UserController::readUser(['full_name' => 'Ana', 'role' => 'admin', 'password' => ''], false);
        $this->assertSame([], $errors, 'Al editar, la contraseña es opcional');
    }

    public function testSignedTokens(): void
    {
        putenv('APP_KEY=' . str_repeat('k', 40));
        $token = Token::sign(['uid' => 7, 'ver' => 1, 'exp' => time() + 60]);
        $this->assertSame(7, Token::verify($token)['uid']);

        [$body, $signature] = explode('.', $token);
        $forged = rtrim(strtr(base64_encode(json_encode(['uid' => 1, 'ver' => 1, 'exp' => time() + 60])), '+/', '-_'), '=');
        $this->assertNull(Token::verify($forged . '.' . $signature), 'Cambiar el usuario invalida la firma');
        $this->assertNull(Token::verify(Token::sign(['uid' => 7, 'exp' => time() - 1])), 'Token vencido');
        $this->assertNull(Token::verify('basura'));
        $this->assertNull(Token::verify(['x']));
    }

    public function testProduct(): void
    {
        $input = ['name' => 'Agua', 'category' => 'bebidas', 'price' => '0.75', 'stock' => '10', 'min_stock' => '2'];
        [$data, $errors] = ProductController::readProduct($input, true);
        $this->assertSame([], $errors);
        $this->assertSame(10, $data['stock']);

        [$data, $errors] = ProductController::readProduct(['stock' => '-5'] + $input, false);
        $this->assertSame([], $errors, 'Al editar, el stock no se lee del formulario');
        $this->assertSame(0, $data['stock']);

        $this->assertSame([], ProductController::validateSale(['product_id' => '1', 'quantity' => '2', 'member_id' => '']));
        $errors = ProductController::validateSale(['product_id' => '1 OR 1=1', 'quantity' => '0', 'member_id' => 'x']);
        $this->assertSame(['product_id', 'quantity', 'member_id'], array_keys($errors));
    }
}
