<?php

declare(strict_types=1);

/**
 * Script CLI para inicializar el primer usuario administrador sin hardcodear contraseñas.
 *
 * Uso:
 *   INITIAL_ADMIN_EMAIL=admin@gimnasio.local INITIAL_ADMIN_PASSWORD=TuPassword123 php database/seed_users.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Este script solo puede ejecutarse desde CLI.');
}

require_once dirname(__DIR__) . '/config/autoload.php';
Env::load(dirname(__DIR__) . '/.env');

$email = strtolower(Validator::trimmedString(Env::get('INITIAL_ADMIN_EMAIL', '')));
$fullName = Validator::trimmedString(Env::get('INITIAL_ADMIN_NAME', 'Administrador Principal'));
$password = Env::get('INITIAL_ADMIN_PASSWORD', '');

if (!Validator::isValidEmail($email, 120)) {
    fwrite(STDERR, "Error: define un INITIAL_ADMIN_EMAIL válido en el entorno.\n");
    exit(1);
}

if (!Validator::isStrongPassword($password)) {
    fwrite(STDERR, "Error: INITIAL_ADMIN_PASSWORD debe tener al menos 8 caracteres, letras y números.\n");
    exit(1);
}

$userModel = new User();

if ($userModel->emailExists($email)) {
    fwrite(STDOUT, "El usuario administrador ya existe (" . $email . "). No se realizaron cambios.\n");
    exit(0);
}

$id = $userModel->create([
    'full_name' => $fullName,
    'email' => $email,
    'password' => $password,
    'role' => Permissions::ROLE_ADMIN,
    'status' => 'active',
]);

fwrite(STDOUT, "Usuario administrador creado correctamente (ID: " . $id . ").\n");
