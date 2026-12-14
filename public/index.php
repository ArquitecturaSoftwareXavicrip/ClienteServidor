<?php
/**
 * Punto de Entrada Principal - Router
 * 
 * Este archivo actúa como el SERVIDOR que recibe todas las peticiones HTTP del CLIENTE.
 * 
 * Flujo Cliente-Servidor:
 * 1. CLIENTE (navegador) → Envía petición HTTP a este archivo
 * 2. SERVIDOR (este archivo) → Interpreta la URL y delega al controlador apropiado
 * 3. CONTROLADOR → Procesa la petición, accede al MODELO
 * 4. MODELO → Consulta/actualiza la base de datos
 * 5. CONTROLADOR → Genera respuesta HTML usando la VISTA
 * 6. SERVIDOR → Envía respuesta HTML al CLIENTE
 * 7. CLIENTE → Renderiza la respuesta en el navegador
 */

// Configuración de rutas base
define('BASE_PATH', dirname(__DIR__));
define('PUBLIC_PATH', __DIR__);

// ADR-09: identificador de la petición (llega desde el nodo CLIENTE o se genera aquí)
require_once BASE_PATH . '/config/AppLog.php';
header('X-Request-ID: ' . AppLog::requestId());
header('X-Servidor: ' . gethostname()); // CS-004: muestra qué réplica del SERVIDOR respondió
set_exception_handler(function ($e) {
    AppLog::fail(500, 'Error del servidor', get_class($e) . ': ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
});

// Autocarga de clases
spl_autoload_register(function ($class) {
    $paths = [
        BASE_PATH . '/models/' . $class . '.php',
        BASE_PATH . '/controllers/' . $class . '.php',
        BASE_PATH . '/config/' . $class . '.php'
    ];
    
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            break;
        }
    }
});

// SERVIDOR: Obtiene parámetros de la petición HTTP del CLIENTE
$controllerName = $_GET['controller'] ?? null;
$action = $_GET['action'] ?? 'index';

// SERVIDOR: Mapea nombres de controladores a clases
$controllers = [
    'member' => 'MemberController',
    'class' => 'ClassController',
    'payment' => 'PaymentController',
    'routine' => 'RoutineController',
    'exercise' => 'ExerciseController',
    'assignment' => 'AssignmentController',
    'workout' => 'WorkoutController',
    // Módulos nuevos
    'service' => 'ServiceController',
    'locker' => 'LockerController',
    'diet' => 'DietController',
    'product' => 'ProductController',
    // Módulo Accesos: autenticación y administración de usuarios y roles
    'auth' => 'AuthController',
    'user' => 'UserController'
];

// SERVIDOR: Autenticación y autorización ANTES de ejecutar cualquier controlador.
// SERVIDOR SIN ESTADO (CS-004): no hay sesiones; el CLIENTE envía un token firmado en una cookie
// y el SERVIDOR verifica la firma en cada petición. Cualquier réplica del SERVIDOR puede atenderla.
SecureController::startRequest();
$currentUser = AuthController::currentUser();

if (!is_string($controllerName) || !in_array($controllerName, Permissions::PUBLIC_CONTROLLERS, true)) {
    if (!$currentUser) {
        header('Location: /index.php?controller=auth&action=login');
        exit;
    }
    // Con contraseña temporal solo puede cambiarla
    if ($currentUser['must_change_password']) {
        header('Location: /index.php?controller=auth&action=password');
        exit;
    }
    if ($controllerName === null) {
        $controllerName = Permissions::home($currentUser['role']);
    }
    if (is_string($controllerName) && isset($controllers[$controllerName])
        && !Permissions::can($currentUser['role'], $controllerName)) {
        AppLog::write('warning', 'Acceso denegado al rol ' . $currentUser['role'] . ' en ' . $controllerName);
        AppLog::fail(403, 'Acceso denegado: su rol no tiene permiso para este módulo');
    }
}

// SERVIDOR: Valida que el controlador existe
if (!is_string($controllerName) || !isset($controllers[$controllerName])) {
    AppLog::fail(404, 'Controlador no encontrado');
}

$controllerClass = $controllers[$controllerName];

// SERVIDOR: Valida que la clase del controlador existe
if (!class_exists($controllerClass)) {
    AppLog::fail(500, 'Error del servidor', 'Clase del controlador no encontrada: ' . $controllerClass);
}

// SERVIDOR: Crea instancia del controlador y ejecuta la acción
try {
    $controller = new $controllerClass();
    
    // SERVIDOR: Valida que el método existe
    // Solo acciones públicas: ni métodos internos ni mágicos
    if (!is_string($action) || strpos($action, '__') === 0 || !is_callable([$controller, $action])
        || (new ReflectionMethod($controller, $action))->isStatic()) {
        AppLog::fail(404, 'Acción no encontrada');
    }
    
    // SERVIDOR: Ejecuta la acción del controlador
    // La acción puede:
    // - Acceder a modelos (base de datos)
    // - Generar vistas (HTML para el CLIENTE)
    // - Redirigir al CLIENTE a otra página
    $controller->$action();
    
} catch (Throwable $e) {
    // SERVIDOR: el detalle técnico va al log con el ID de la petición; el CLIENTE recibe
    // un mensaje genérico con el código de seguimiento (no se revelan SQL, host ni usuario)
    AppLog::fail(500, 'Error del servidor', get_class($e) . ': ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
}

