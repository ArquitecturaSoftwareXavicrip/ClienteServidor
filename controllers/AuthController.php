<?php

/**
 * Controlador de Autenticación (SERVIDOR): inicio y cierre de sesión y cambio de contraseña.
 * SERVIDOR SIN ESTADO (CS-004): al iniciar sesión se entrega un token firmado en una cookie
 * HttpOnly y SameSite=Strict; el SERVIDOR no guarda sesiones.
 */

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../config/Permissions.php';
require_once __DIR__ . '/../config/Token.php';
require_once __DIR__ . '/SecureController.php';

class AuthController extends SecureController
{
    public const MAX_FAILURES = 5;
    public const LOCK_MINUTES = 15;

    /** Hash de una cadena aleatoria descartada: sirve para gastar el mismo tiempo si el usuario no existe */
    private const DUMMY_HASH = '$2y$10$l9a8hnYaThI81jg1swrcHearP1NHz166u1DhNlrAHKi6uyh8vvcK6';

    private const LOGIN_URL = '/index.php?controller=auth&action=login';

    private $userModel;

    public function __construct()
    {
        parent::__construct();
        $this->userModel = new User();
    }

    public function login()
    {
        if (self::currentUser()) {
            $this->redirect('/index.php');
        }
        $this->showLogin('', null);
    }

    public function authenticate()
    {
        $this->requireValidPost();
        $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $ip = $_SERVER['HTTP_X_REAL_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? null;

        if ($username === '' || $password === '' || strlen($username) > 50) {
            $this->showLogin($username, 'Ingrese usuario y contraseña');
            return;
        }
        if ($this->userModel->recentFailures($username, self::LOCK_MINUTES) >= self::MAX_FAILURES) {
            $this->userModel->logAttempt(null, $username, false, 'Bloqueado por intentos fallidos', $ip);
            $this->showLogin($username, 'Demasiados intentos fallidos. Espere ' . self::LOCK_MINUTES . ' minutos.');
            return;
        }

        $user = $this->userModel->findForLogin($username);
        // Se verifica un hash aunque el usuario no exista, para no revelarlo por el tiempo de respuesta
        $valid = password_verify($password, $user ? $user['password_hash'] : self::DUMMY_HASH);

        if (!$user || !$valid || !$user['active']) {
            $reason = !$user ? 'Usuario inexistente' : (!$valid ? 'Contraseña incorrecta' : 'Usuario desactivado');
            $this->userModel->logAttempt($user ? $user['id'] : null, $username, false, $reason, $ip);
            $this->showLogin($username, 'Usuario o contraseña incorrectos');
            return;
        }

        $this->userModel->logAttempt($user['id'], $username, true, 'Ingreso correcto', $ip);
        $this->userModel->touchLogin($user['id']);
        self::issueAuthToken($user);
        $this->redirect('/index.php');
    }

    public function logout()
    {
        $this->requireValidPost();
        // Sin estado: se borra la cookie y se sube la versión para invalidar el token aunque alguien lo haya copiado
        $user = self::currentUser();
        if ($user) {
            $this->userModel->revokeTokens($user['id']);
        }
        self::clearAuthToken();
        $this->redirect(self::LOGIN_URL . '&bye=1');
    }

    public function password()
    {
        $this->requireUser();
        $this->showPassword([]);
    }

    public function changePassword()
    {
        $this->requireValidPost();
        $user = $this->requireUser();
        $errors = [];
        if (!$this->userModel->verifyPassword($user['id'], (string) ($_POST['current'] ?? ''))) {
            $errors['current'] = 'La contraseña actual no es correcta';
        }
        $error = self::passwordError($_POST['new'] ?? null);
        if ($error !== null) {
            $errors['new'] = $error;
        } elseif (($_POST['new'] ?? '') !== ($_POST['confirm'] ?? '')) {
            $errors['confirm'] = 'Las contraseñas no coinciden';
        } elseif (($_POST['new'] ?? '') === ($_POST['current'] ?? '')) {
            $errors['new'] = 'La nueva contraseña debe ser distinta de la actual';
        }
        if ($errors) {
            $this->showPassword($errors);
            return;
        }
        $this->userModel->setPassword($user['id'], $_POST['new'], false);
        // El cambio invalida los tokens anteriores: se entrega uno nuevo solo a este CLIENTE
        self::issueAuthToken($this->userModel->getById($user['id']));
        $this->redirect('/index.php?success=updated');
    }

    /**
     * Usuario del token firmado de la cookie "auth". Se valida la firma, la expiración y,
     * en la base, que siga activo y que la versión del token no haya sido revocada:
     * desactivar un usuario o cambiar su rol tiene efecto inmediato. Lo usa el router.
     */
    public static function currentUser()
    {
        if (self::user() !== null) {
            return self::user();
        }
        $payload = Token::verify($_COOKIE[self::AUTH_COOKIE] ?? null);
        if ($payload === null || !isset($payload['uid'], $payload['ver']) || !is_int($payload['uid'])) {
            return null;
        }
        $user = (new User())->getById($payload['uid']);
        if (!$user || !$user['active'] || (int) $user['token_version'] !== $payload['ver']) {
            return null;
        }
        self::setUser($user);
        return $user;
    }

    /** Política de contraseñas; null si es válida */
    public static function passwordError($password)
    {
        if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72) {
            return 'La contraseña debe tener entre 8 y 72 caracteres';
        }
        if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            return 'La contraseña debe tener letras y números';
        }
        return null;
    }

    private function requireUser()
    {
        $user = self::currentUser();
        if (!$user) {
            $this->redirect(self::LOGIN_URL);
        }
        return $user;
    }

    private function showLogin($username, $error)
    {
        require_once __DIR__ . '/../views/auth/login.php';
    }

    private function showPassword(array $errors)
    {
        $forced = !empty(self::user()['must_change_password']);
        require_once __DIR__ . '/../views/auth/password.php';
    }
}
