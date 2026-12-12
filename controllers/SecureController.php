<?php

/**
 * Base de los controladores del módulo de rutinas (SERVIDOR): sesión, token CSRF,
 * cambios solo por POST y validación de entradas del CLIENTE.
 */
abstract class SecureController
{
    protected const MAX_ID = 2147483647;

    public function __construct()
    {
        date_default_timezone_set('America/Guayaquil');
        if (session_status() === PHP_SESSION_NONE) {
            session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict']);
        }
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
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

    protected function requireValidPost()
    {
        $token = $_POST['csrf'] ?? '';
        if (
            ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
            || !is_string($token)
            || !hash_equals($_SESSION['csrf'], $token)
        ) {
            http_response_code(403);
            die('Petición no autorizada');
        }
    }

    protected function redirect($url)
    {
        header('Location: ' . $url);
        exit;
    }
}
