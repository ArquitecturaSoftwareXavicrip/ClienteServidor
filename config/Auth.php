<?php
// SERVIDOR: Helper Auth - Gestiona sesión PHP y autorización RBAC por controlador

class Auth
{
    private const SESSION_KEY = 'gym_auth_user';

    /** @var array<string, string> */
    private static array $registeredControllers = [];

    /**
     * SERVIDOR: Inicia la sesión PHP de forma segura en el nodo servidor.
     */
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    /**
     * SERVIDOR: Registra el mapa de controladores activos del router principal.
     *
     * @param array<string, string> $controllers
     */
    public static function setRegisteredControllers(array $controllers): void
    {
        self::$registeredControllers = $controllers;
    }

    /**
     * SERVIDOR: Retorna los controladores registrados en public/index.php.
     *
     * @return array<string, string>
     */
    public static function getRegisteredControllers(): array
    {
        return self::$registeredControllers;
    }

    /**
     * SERVIDOR: Guarda la identidad autenticada en sesión tras verificar credenciales.
     *
     * @param array<string, mixed> $user
     */
    public static function login(array $user): void
    {
        self::startSession();

        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }

        $_SESSION[self::SESSION_KEY] = [
            'id' => (int) $user['id'],
            'name' => (string) $user['name'],
            'email' => (string) $user['email'],
            'role_id' => (int) $user['role_id'],
            'role_name' => (string) $user['role_name'],
            'role_status' => (string) ($user['role_status'] ?? 'active'),
            'permissions' => (string) ($user['role_permissions'] ?? $user['permissions'] ?? ''),
            'status' => (string) ($user['status'] ?? 'active'),
        ];
    }

    /**
     * SERVIDOR: Cierra la sesión actual y elimina su cookie asociada.
     */
    public static function logout(): void
    {
        self::startSession();

        unset($_SESSION[self::SESSION_KEY]);
        $_SESSION = [];

        if (ini_get('session.use_cookies') && !headers_sent()) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'] ?? '/',
                $params['domain'] ?? '',
                (bool) ($params['secure'] ?? false),
                (bool) ($params['httponly'] ?? true)
            );
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    /**
     * SERVIDOR: Obtiene el usuario autenticado validando su estado vigente en BD.
     *
     * @return array<string, mixed>|null
     */
    public static function currentUser(): ?array
    {
        self::startSession();

        if (!isset($_SESSION[self::SESSION_KEY]['id'])) {
            return null;
        }

        $userId = (int) $_SESSION[self::SESSION_KEY]['id'];
        if ($userId <= 0) {
            self::logout();
            return null;
        }

        $userModel = new User();
        $freshUser = $userModel->getById($userId);

        if (
            $freshUser === null
            || ($freshUser['status'] ?? '') !== 'active'
            || ($freshUser['role_status'] ?? '') !== 'active'
        ) {
            self::logout();
            return null;
        }

        $_SESSION[self::SESSION_KEY] = [
            'id' => (int) $freshUser['id'],
            'name' => (string) $freshUser['name'],
            'email' => (string) $freshUser['email'],
            'role_id' => (int) $freshUser['role_id'],
            'role_name' => (string) $freshUser['role_name'],
            'role_status' => (string) $freshUser['role_status'],
            'permissions' => (string) $freshUser['role_permissions'],
            'status' => (string) $freshUser['status'],
        ];

        return $freshUser;
    }

    /**
     * SERVIDOR: Determina si el usuario tiene permiso para acceder al controlador dado.
     *
     * @param array<string, mixed>|null $user
     */
    public static function canAccess(?array $user, string $controllerName): bool
    {
        if ($controllerName === 'auth') {
            return true;
        }

        if ($user === null) {
            return false;
        }

        if (($user['status'] ?? '') !== 'active' || ($user['role_status'] ?? '') !== 'active') {
            return false;
        }

        if (Role::isAdminRole(['name' => $user['role_name'] ?? ''])) {
            return true;
        }

        $rawPermissions = trim((string) ($user['role_permissions'] ?? $user['permissions'] ?? ''));
        if ($rawPermissions === '*') {
            return true;
        }

        $allowedModules = Role::parsePermissions($rawPermissions);

        return in_array($controllerName, $allowedModules, true);
    }

    /**
     * SERVIDOR: Obtiene el primer módulo autorizado y registrado para el usuario.
     *
     * @param array<string, mixed>|null $user
     * @param array<string, string> $registeredControllers
     */
    public static function getDefaultAuthorizedController(?array $user, array $registeredControllers): ?string
    {
        foreach (array_keys($registeredControllers) as $controllerKey) {
            if ($controllerKey === 'auth') {
                continue;
            }
            if (self::canAccess($user, $controllerKey)) {
                return $controllerKey;
            }
        }

        return null;
    }

    /**
     * SERVIDOR: Exige sesión válida y permiso explícito antes de ejecutar el controlador.
     *
     * @param array<string, string> $registeredControllers
     */
    public static function requireAccess(string $controllerName, array $registeredControllers): void
    {
        self::setRegisteredControllers($registeredControllers);
        self::startSession();

        $hadSession = isset($_SESSION[self::SESSION_KEY]);
        $user = self::currentUser();

        if ($user === null) {
            $error = $hadSession ? 'session_inactive' : 'auth_required';
            header('Location: /index.php?controller=auth&action=login&error=' . $error);
            exit;
        }

        if (!self::canAccess($user, $controllerName)) {
            $fallback = self::getDefaultAuthorizedController($user, $registeredControllers);
            if ($fallback !== null) {
                header('Location: /index.php?controller=' . urlencode($fallback) . '&action=index&error=forbidden');
                exit;
            }

            self::logout();
            header('Location: /index.php?controller=auth&action=login&error=forbidden');
            exit;
        }
    }
}
