<?php

declare(strict_types=1);

/**
 * Utilidades centrales de seguridad web (XSS, CSRF, sesiones, cabeceras y errores).
 */
class Security
{
    /**
     * Escapa cualquier valor dinámico para impresión segura en HTML/atributos.
     *
     * @param mixed $value
     */
    public static function e($value): string
    {
        if ($value === null) {
            return '';
        }

        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Emite encabezados HTTP de seguridad compatibles con SSR y Reverse Proxy.
     */
    public static function sendSecurityHeaders(): void
    {
        if (headers_sent()) {
            return;
        }

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        $csp = "default-src 'self'; style-src 'self'; script-src 'self'; "
            . "form-action 'self'; frame-ancestors 'self'";
        header('Content-Security-Policy: ' . $csp);
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    }

    /**
     * Inicia una sesión PHP endurecida con cookies seguras y control de inactividad.
     */
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            self::enforceSessionTimeout();
            return;
        }

        if (PHP_SAPI === 'cli') {
            if (!isset($_SESSION)) {
                $_SESSION = [];
            }
            return;
        }

        $isHttps = self::isHttpsRequest();
        $cookieSecure = $isHttps || Env::getBool('SESSION_COOKIE_SECURE', false);
        $sessionName = Env::get('SESSION_NAME', 'GYMSESSID');

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');

        session_name($sessionName);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $cookieSecure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
        self::enforceSessionTimeout();
    }

    /**
     * Detecta si la petición original del cliente llegó sobre HTTPS (directo o vía Reverse Proxy).
     */
    public static function isHttpsRequest(): bool
    {
        $https = $_SERVER['HTTPS'] ?? '';
        if (is_string($https) && strtolower($https) !== 'off' && $https !== '') {
            return true;
        }

        $forwardedProto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
        if (is_string($forwardedProto) && strtolower(trim(explode(',', $forwardedProto)[0])) === 'https') {
            return true;
        }

        return false;
    }

    /**
     * Cierra la sesión si superó el tiempo máximo de inactividad.
     */
    private static function enforceSessionTimeout(): void
    {
        $lifetime = (int) Env::get('SESSION_LIFETIME', '3600');
        if ($lifetime <= 0) {
            $lifetime = 3600;
        }

        $now = time();
        if (isset($_SESSION['last_activity']) && is_int($_SESSION['last_activity'])) {
            if (($now - $_SESSION['last_activity']) > $lifetime) {
                $_SESSION = [];
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_regenerate_id(true);
                }
                $_SESSION['flash_messages'][] = [
                    'type' => 'error',
                    'message' => 'Tu sesión expiró por inactividad. Inicia sesión nuevamente.',
                ];
            }
        }

        $_SESSION['last_activity'] = $now;
    }

    /**
     * Obtiene o genera el token CSRF criptográfico de la sesión actual.
     */
    public static function csrfToken(): string
    {
        self::startSession();

        if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    /**
     * Regenera el token CSRF (ej. tras login).
     */
    public static function regenerateCsrfToken(): string
    {
        self::startSession();
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        return $_SESSION['csrf_token'];
    }

    /**
     * Retorna el input HTML oculto con el token CSRF escapado.
     */
    public static function csrfField(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . self::e(self::csrfToken()) . '">';
    }

    /**
     * Valida un token CSRF usando comparación en tiempo constante.
     */
    public static function verifyCsrfToken(?string $token): bool
    {
        self::startSession();

        if (
            $token === null
            || $token === ''
            || !isset($_SESSION['csrf_token'])
            || !is_string($_SESSION['csrf_token'])
        ) {
            return false;
        }

        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Exige que la solicitud actual sea POST con token CSRF válido.
     */
    public static function requirePostAndCsrf(): void
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if ($method !== 'POST') {
            self::renderError(
                405,
                'Método no permitido',
                'Esta operación requiere una solicitud HTTP POST válida.'
            );
        }

        $token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
            ? $_POST['csrf_token']
            : null;

        if (!self::verifyCsrfToken($token)) {
            self::renderError(
                403,
                'Solicitud rechazada (CSRF)',
                'El token de seguridad no es válido o ha expirado. Recarga el formulario e intenta de nuevo.'
            );
        }
    }

    /**
     * Guarda un mensaje flash de una sola lectura en sesión.
     */
    public static function setFlash(string $type, string $message): void
    {
        self::startSession();
        $allowedType = in_array($type, ['success', 'error', 'warning', 'info'], true) ? $type : 'info';
        $_SESSION['flash_messages'][] = [
            'type' => $allowedType,
            'message' => $message,
        ];
    }

    /**
     * Extrae y limpia los mensajes flash pendientes.
     *
     * @return array<int, array{type: string, message: string}>
     */
    public static function consumeFlashes(): array
    {
        self::startSession();
        $flashes = $_SESSION['flash_messages'] ?? [];
        unset($_SESSION['flash_messages']);

        return is_array($flashes) ? $flashes : [];
    }

    /**
     * Redirige usando una ruta relativa segura (patrón PRG).
     *
     * @return never
     */
    public static function redirect(string $path): void
    {
        if (!str_starts_with($path, '/')) {
            $path = '/index.php';
        }

        header('Location: ' . $path, true, 302);
        exit;
    }

    /**
     * Renderiza una página de error controlada con código HTTP semántico.
     *
     * @return never
     */
    public static function renderError(int $statusCode, string $title, string $message): void
    {
        if (!headers_sent()) {
            http_response_code($statusCode);
        }

        $errorCode = $statusCode;
        $errorTitle = $title;
        $errorMessage = $message;

        $errorView = dirname(__DIR__) . '/views/errors/error.php';
        if (is_file($errorView)) {
            require $errorView;
        } else {
            echo self::e((string) $statusCode . ' - ' . $title . ': ' . $message);
        }

        exit;
    }
}
