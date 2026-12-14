<?php
// SERVIDOR: Controlador AuthController - Gestiona inicio y cierre de sesión

class AuthController
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    /**
     * SERVIDOR: Muestra el formulario de inicio de sesión al CLIENTE.
     */
    public function login(): void
    {
        $currentUser = Auth::currentUser();
        if ($currentUser !== null) {
            $defaultController = Auth::getDefaultAuthorizedController(
                $currentUser,
                Auth::getRegisteredControllers()
            );
            if ($defaultController !== null) {
                header('Location: /index.php?controller=' . urlencode($defaultController) . '&action=index');
                exit;
            }
            Auth::logout();
        }

        $email = '';
        $errors = [];
        $authError = '';

        require_once __DIR__ . '/../views/auth/login.php';
    }

    /**
     * SERVIDOR: Procesa credenciales del CLIENTE y crea la sesión autenticada.
     */
    public function authenticate(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /index.php?controller=auth&action=login');
            exit;
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        $submittedSecret = (string) ($_POST['password'] ?? '');
        $errors = [];
        $authError = '';

        if ($email === '') {
            $errors['email'] = 'El correo electrónico es obligatorio';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Ingrese un correo electrónico válido';
        }

        if ($submittedSecret === '') {
            $errors['password'] = 'La contraseña es obligatoria';
        }

        if (!empty($errors)) {
            require_once __DIR__ . '/../views/auth/login.php';
            return;
        }

        $user = $this->userModel->getByEmail($email);

        if ($user === null || !password_verify($submittedSecret, (string) $user['password_hash'])) {
            $authError = 'Credenciales incorrectas';
            require_once __DIR__ . '/../views/auth/login.php';
            return;
        }

        if (($user['status'] ?? '') !== 'active' || ($user['role_status'] ?? '') !== 'active') {
            $authError = 'Su cuenta o rol está inactivo. Contacte al administrador.';
            require_once __DIR__ . '/../views/auth/login.php';
            return;
        }

        $defaultController = Auth::getDefaultAuthorizedController(
            $user,
            Auth::getRegisteredControllers()
        );

        if ($defaultController === null) {
            $authError = 'Su rol no tiene módulos habilitados para ingresar.';
            require_once __DIR__ . '/../views/auth/login.php';
            return;
        }

        $this->userModel->updateLastLogin((int) $user['id']);
        Auth::login($user);

        header('Location: /index.php?controller=' . urlencode($defaultController) . '&action=index');
        exit;
    }

    /**
     * SERVIDOR: Cierra la sesión activa y redirige al login del CLIENTE.
     */
    public function logout(): void
    {
        Auth::logout();
        header('Location: /index.php?controller=auth&action=login&success=logged_out');
        exit;
    }
}
