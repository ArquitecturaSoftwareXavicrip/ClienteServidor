<?php

/**
 * Correlación de peticiones (ADR-09) y registro del SERVIDOR.
 *
 * Cada petición tiene un identificador: lo genera Nginx en el nodo CLIENTE ($request_id) y lo
 * envía en la cabecera X-Request-ID; si no llega, el SERVIDOR crea uno. El mismo ID se devuelve
 * al navegador, aparece en el log de Nginx, en el de Apache y en cada línea de error de PHP.
 */
class AppLog
{
    private static $requestId = null;

    public static function requestId()
    {
        if (self::$requestId === null) {
            $incoming = $_SERVER['HTTP_X_REQUEST_ID'] ?? '';
            self::$requestId = is_string($incoming) && preg_match('/^[A-Za-z0-9-]{8,64}$/', $incoming) === 1
                ? $incoming
                : bin2hex(random_bytes(16));
        }
        return self::$requestId;
    }

    /** Escribe en el log del SERVIDOR (stderr de Apache en Docker) con el ID de la petición */
    public static function write($level, $message)
    {
        error_log(sprintf('[gimnasio] [%s] [req=%s] %s', $level, self::requestId(), $message));
    }

    /**
     * Responde al CLIENTE con un mensaje genérico y el código de seguimiento; el detalle
     * técnico (SQL, host, usuario) queda solo en el log del SERVIDOR (CS-005).
     */
    public static function fail($status, $publicMessage, $detail = null)
    {
        if ($detail !== null) {
            self::write('error', $detail);
        }
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: text/plain; charset=UTF-8');
        }
        echo $publicMessage . "\nCódigo de seguimiento: " . self::requestId() . "\n";
        exit;
    }
}
