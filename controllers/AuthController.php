<?php

declare(strict_types=1);

/**
 * Controlador de Autenticación (inicio y cierre de sesión).
 */
class AuthController
{
    private User $userModel;

    public function __construct(?User $userModel = null)
    {
        $this->userModel = $userModel ?? new User();
    }

    /**
     * Muestra el formulario de inicio de sesión.
     */
    public function loginForm(): void
    {
        if (Auth::check()) {
            Security::redirect('/index.php?controller=member&action=index');
        }

        $errors = [];
        $oldEmail = '';
        require __DIR__ . '/../views/auth/login.php';
    }

    /**
     * Procesa el inicio de sesión mediante POST y CSRF.
     */
    public function login(): void
    {
        Security::requirePostAndCsrf();

        $email = Validator::trimmedString($_POST['email'] ?? '');
        $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        $errors = [];

        if (!Validator::isValidEmail($email, 120)) {
            $errors['email'] = 'Ingresa un correo electrónico válido.';
        }

        if ($password === '') {
            $errors['password'] = 'Ingresa tu contraseña.';
        }

        if (empty($errors)) {
            $user = $this->userModel->findByEmailForAuth($email);

            if (
                is_array($user)
                && ($user['status'] ?? '') === 'active'
                && isset($user['password_hash'])
                && is_string($user['password_hash'])
                && password_verify($password, $user['password_hash'])
            ) {
                $this->userModel->touchLastLogin((int) $user['id']);
                Auth::loginUser($user);
                Security::setFlash('success', 'Bienvenido, ' . (string) $user['full_name'] . '.');
                Security::redirect('/index.php?controller=member&action=index');
            }

            // Mensaje genérico: no revela si el correo existe ni registra contraseñas
            $errors['credentials'] = 'Credenciales inválidas o usuario inactivo.';
            error_log('[Proyecto-Gym] Intento de inicio de sesión fallido para correo: ' . strtolower($email));
        }

        $oldEmail = $email;
        require __DIR__ . '/../views/auth/login.php';
    }

    /**
     * Cierra la sesión activa mediante POST y CSRF.
     */
    public function logout(): void
    {
        Security::requirePostAndCsrf();
        Auth::logout();
        Security::setFlash('success', 'Sesión cerrada correctamente.');
        Security::redirect('/index.php?controller=auth&action=loginForm');
    }
}
