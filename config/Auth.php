<?php

declare(strict_types=1);

/**
 * Servicio de autenticación y autorización en sesión PHP.
 */
class Auth
{
    /**
     * Obtiene los datos seguros del usuario autenticado o null.
     *
     * @return array{id: int, full_name: string, email: string, role: string}|null
     */
    public static function user(): ?array
    {
        Security::startSession();

        if (!isset($_SESSION['auth_user']) || !is_array($_SESSION['auth_user'])) {
            return null;
        }

        $user = $_SESSION['auth_user'];
        if (
            !isset($user['id'], $user['full_name'], $user['email'], $user['role'])
            || !is_int($user['id'])
            || !is_string($user['full_name'])
            || !is_string($user['email'])
            || !is_string($user['role'])
        ) {
            return null;
        }

        return [
            'id' => $user['id'],
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
    }

    /**
     * Indica si existe un usuario autenticado.
     */
    public static function check(): bool
    {
        return self::user() !== null;
    }

    /**
     * Retorna el rol del usuario actual o null si no está autenticado.
     */
    public static function role(): ?string
    {
        $user = self::user();
        return $user !== null ? $user['role'] : null;
    }

    /**
     * Retorna el ID del usuario actual o null.
     */
    public static function id(): ?int
    {
        $user = self::user();
        return $user !== null ? $user['id'] : null;
    }

    /**
     * Verifica si el usuario actual posee permiso para controller/action.
     */
    public static function can(string $controller, string $action): bool
    {
        $role = self::role();
        if ($role === null) {
            return false;
        }

        return Permissions::can($role, $controller, $action);
    }

    /**
     * Inicia sesión para un usuario validado, regenerando el ID de sesión (anti-fijación).
     *
     * @param array<string, mixed> $user
     */
    public static function loginUser(array $user): void
    {
        Security::startSession();

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        $_SESSION['auth_user'] = [
            'id' => (int) $user['id'],
            'full_name' => (string) $user['full_name'],
            'email' => (string) $user['email'],
            'role' => (string) $user['role'],
        ];
        $_SESSION['last_activity'] = time();
        Security::regenerateCsrfToken();
    }

    /**
     * Cierra la sesión actual y elimina la cookie de sesión.
     */
    public static function logout(): void
    {
        Security::startSession();
        $_SESSION = [];

        if (PHP_SAPI !== 'cli' && ini_get('session.use_cookies') !== false) {
            $sessionName = session_name();
            if ($sessionName !== false) {
                $params = session_get_cookie_params();
                setcookie(
                    $sessionName,
                    '',
                    [
                        'expires' => time() - 42000,
                        'path' => (string) ($params['path'] ?? '/'),
                        'domain' => (string) ($params['domain'] ?? ''),
                        'secure' => (bool) ($params['secure'] ?? false),
                        'httponly' => (bool) ($params['httponly'] ?? true),
                        'samesite' => 'Lax',
                    ]
                );
            }
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    /**
     * Exige sesión autenticada; en caso contrario redirige al login.
     */
    public static function requireAuth(): void
    {
        if (!self::check()) {
            Security::setFlash('warning', 'Debes iniciar sesión para acceder al sistema.');
            Security::redirect('/index.php?controller=auth&action=loginForm');
        }
    }

    /**
     * Exige autenticación y permiso en el servidor para el controlador/acción solicitados.
     */
    public static function requirePermission(string $controller, string $action): void
    {
        self::requireAuth();

        if (!self::can($controller, $action)) {
            Security::renderError(
                403,
                'Acceso denegado',
                'No tienes permisos suficientes para realizar esta operación.'
            );
        }
    }
}
