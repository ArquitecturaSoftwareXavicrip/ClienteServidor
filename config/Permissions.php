<?php

/**
 * Permisos por rol (SERVIDOR). El router consulta esta tabla en cada petición:
 * el menú del CLIENTE solo oculta enlaces, la autorización real ocurre aquí.
 */
class Permissions
{
    public const ROLES = [
        'admin' => 'Administrador',
        'recepcion' => 'Recepción',
        'entrenador' => 'Entrenador',
    ];

    /** Controladores permitidos por rol; el administrador puede usar todos */
    private const ALLOWED = [
        'recepcion' => ['member', 'class', 'payment', 'service', 'locker', 'product'],
        'entrenador' => ['routine', 'exercise', 'assignment', 'workout', 'diet'],
    ];

    /** Controladores que no necesitan sesión iniciada */
    public const PUBLIC_CONTROLLERS = ['auth'];

    public static function can($role, $controller)
    {
        if (in_array($controller, self::PUBLIC_CONTROLLERS, true)) {
            return true;
        }
        if ($role === 'admin') {
            return true;
        }
        return in_array($controller, self::ALLOWED[$role] ?? [], true);
    }

    /** Página de inicio según el rol */
    public static function home($role)
    {
        return $role === 'entrenador' ? 'routine' : 'member';
    }
}
