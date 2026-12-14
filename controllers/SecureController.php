<?php

require_once __DIR__ . '/../config/Token.php';
require_once __DIR__ . '/../config/AppLog.php';

/**
 * Base de los controladores de los módulos nuevos y de rutinas (SERVIDOR): usuario autenticado,
 * token CSRF, cambios solo por POST y validación de entradas del CLIENTE.
 *
 * SERVIDOR SIN ESTADO (CS-004): no se usan sesiones de PHP. El usuario viaja en la cookie
 * "auth" (token firmado) y el CSRF es un token double-submit firmado en la cookie "csrf".
 */
abstract class SecureController
{
    protected const MAX_ID = 2147483647;

    public const AUTH_COOKIE = 'auth';
    public const CSRF_COOKIE = 'csrf';
    public const TOKEN_HOURS = 8;

    /** Usuario autenticado de esta petición (lo carga el router) */
    private static $user = null;
    private static $csrf = null;

    public function __construct()
    {
        self::startRequest();
    }

    /** Prepara la petición: zona horaria y token CSRF (cookie firmada, sin estado en el SERVIDOR) */
    public static function startRequest()
    {
        date_default_timezone_set('America/Guayaquil');
        if (self::$csrf !== null) {
            return;
        }
        $cookie = $_COOKIE[self::CSRF_COOKIE] ?? null;
        $payload = Token::verify($cookie);
        if ($payload !== null && isset($payload['csrf'])) {
            self::$csrf = $cookie;
            return;
        }
        self::$csrf = Token::sign(['csrf' => bin2hex(random_bytes(16)), 'exp' => time() + 86400]);
        self::setCookie(self::CSRF_COOKIE, self::$csrf, time() + 86400);
    }

    /** Valor que las vistas ponen en el campo oculto "csrf" de cada formulario */
    public static function csrf()
    {
        self::startRequest();
        return self::$csrf;
    }

    public static function user()
    {
        return self::$user;
    }

    public static function setUser($user)
    {
        self::$user = $user ?: null;
    }

    /** Entrega al CLIENTE el token de autenticación firmado */
    protected static function issueAuthToken(array $user)
    {
        $expires = time() + self::TOKEN_HOURS * 3600;
        $token = Token::sign(['uid' => (int) $user['id'], 'ver' => (int) $user['token_version'], 'exp' => $expires]);
        self::setCookie(self::AUTH_COOKIE, $token, $expires);
    }

    protected static function clearAuthToken()
    {
        self::setCookie(self::AUTH_COOKIE, '', time() - 3600);
    }

    private static function setCookie($name, $value, $expires)
    {
        if (headers_sent()) {
            return;
        }
        setcookie($name, $value, [
            'expires' => $expires,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Strict',
            'secure' => ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https',
        ]);
    }

    public static function toInt($value, $min, $max)
    {
        $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        return $int === false ? null : $int;
    }

    public static function isText($value, $max)
    {
        // Cuenta caracteres (no bytes) sin depender de la extensión mbstring
        return is_string($value) && trim($value) !== ''
            && preg_match('/^.{1,' . (int) $max . '}$/us', trim($value)) === 1;
    }

    /** Fecha estricta AAAA-MM-DD (rechaza 2026-02-30) */
    public static function isDate($value)
    {
        if (!is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return false;
        }
        $date = DateTime::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    /** Monto con hasta dos decimales entre $min y $max; null si no es válido */
    public static function toMoney($value, $min, $max)
    {
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            return null;
        }
        $value = trim((string) $value);
        if (preg_match('/^\d{1,8}(\.\d{1,2})?$/', $value) !== 1) {
            return null;
        }
        $amount = (float) $value;
        return ($amount < $min || $amount > $max) ? null : round($amount, 2);
    }

    /** Texto opcional: null si viene vacío, false si es inválido */
    public static function optionalText($value, $max)
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }
        return self::isText($value, $max) ? trim($value) : false;
    }

    protected function requireValidPost()
    {
        // Double-submit: el campo del formulario debe ser igual a la cookie firmada
        $token = $_POST['csrf'] ?? '';
        $cookie = $_COOKIE[self::CSRF_COOKIE] ?? '';
        if (
            ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
            || !is_string($token) || !is_string($cookie)
            || !hash_equals($cookie, $token)
            || !isset(Token::verify($cookie)['csrf'])
        ) {
            AppLog::write('warning', 'POST rechazado: falta el token CSRF o no coincide');
            AppLog::fail(403, 'Petición no autorizada');
        }
    }

    protected function redirect($url)
    {
        header('Location: ' . $url);
        exit;
    }
}
