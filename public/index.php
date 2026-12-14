<?php

/**
 * Punto de Entrada Principal — Front Controller (Arquitectura A: MVC + SSR).
 *
 * Centraliza:
 * - Autoloading seguro compatible con PSR-12 y Linux.
 * - Cabeceras HTTP de seguridad y sesión PHP endurecida.
 * - Lista blanca estricta de controladores, acciones públicas y métodos HTTP.
 * - Verificación de autenticación y RBAC en servidor.
 * - Manejo controlado de errores (Throwable) sin exposición de detalles internos.
 */

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('PUBLIC_PATH', __DIR__);

require_once BASE_PATH . '/config/autoload.php';

Env::load(BASE_PATH . '/.env');

if (Env::get('APP_ENV', 'production') !== 'development') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

Security::sendSecurityHeaders();
Security::startSession();

// Lista blanca de controladores permitidos
$controllers = [
    'auth' => 'AuthController',
    'member' => 'MemberController',
    'class' => 'ClassController',
    'payment' => 'PaymentController',
    'instructor' => 'InstructorController',
    'user' => 'UserController',
];

// Lista blanca de acciones públicas permitidas por controlador y método HTTP
$allowedActions = [
    'auth' => [
        'loginForm' => 'GET',
        'login' => 'POST',
        'logout' => 'POST',
    ],
    'member' => [
        'index' => 'GET',
        'create' => 'GET',
        'store' => 'POST',
        'edit' => 'GET',
        'update' => 'POST',
        'delete' => 'POST',
    ],
    'class' => [
        'index' => 'GET',
        'create' => 'GET',
        'store' => 'POST',
        'edit' => 'GET',
        'update' => 'POST',
        'delete' => 'POST',
    ],
    'payment' => [
        'index' => 'GET',
        'create' => 'GET',
        'store' => 'POST',
    ],
    'instructor' => [
        'index' => 'GET',
        'show' => 'GET',
        'create' => 'GET',
        'store' => 'POST',
        'edit' => 'GET',
        'update' => 'POST',
        'deactivate' => 'POST',
        'activate' => 'POST',
    ],
    'user' => [
        'index' => 'GET',
        'create' => 'GET',
        'store' => 'POST',
        'edit' => 'GET',
        'update' => 'POST',
        'toggleStatus' => 'POST',
    ],
];

$defaultController = Auth::check() ? 'member' : 'auth';
$defaultAction = Auth::check() ? 'index' : 'loginForm';

$controllerName = isset($_GET['controller']) && is_string($_GET['controller'])
    ? trim($_GET['controller'])
    : $defaultController;
$action = isset($_GET['action']) && is_string($_GET['action'])
    ? trim($_GET['action'])
    : $defaultAction;

if (!isset($controllers[$controllerName])) {
    Security::renderError(404, 'Recurso no encontrado', 'El módulo solicitado no existe.');
}

if (!isset($allowedActions[$controllerName][$action])) {
    Security::renderError(404, 'Acción no encontrada', 'La acción solicitada no está disponible.');
}

$expectedMethod = $allowedActions[$controllerName][$action];
$actualMethod = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

if ($actualMethod !== $expectedMethod) {
    header('Allow: ' . $expectedMethod);
    Security::renderError(
        405,
        'Método HTTP no permitido',
        'Esta operación solo acepta solicitudes HTTP ' . $expectedMethod . '.'
    );
}

// Exigir autenticación y permisos en servidor para todas las rutas protegidas
$publicAuthRoutes = ['loginForm', 'login'];
if ($controllerName !== 'auth' || !in_array($action, $publicAuthRoutes, true)) {
    Auth::requireAuth();
    if ($controllerName !== 'auth') {
        Auth::requirePermission($controllerName, $action);
    }
}

$controllerClass = $controllers[$controllerName];

try {
    if (!class_exists($controllerClass)) {
        throw new RuntimeException('Controlador no disponible: ' . $controllerClass);
    }

    $controller = new $controllerClass();
    $callable = [$controller, $action];
    if (!is_callable($callable)) {
        throw new RuntimeException('Acción no invocable: ' . $controllerClass . '::' . $action);
    }

    $callable();
} catch (Throwable $e) {
    error_log(
        sprintf(
            '[Proyecto-Gym] Excepción no controlada (%s::%s): %s en %s:%d',
            $controllerClass,
            $action,
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        )
    );
    Security::renderError(
        500,
        'Error interno del servidor',
        'Ocurrió un problema inesperado al procesar tu solicitud. Intenta nuevamente más tarde.'
    );
}
