<?php

require_once __DIR__ . '/database.php';

/**
 * Tokens firmados (SERVIDOR SIN ESTADO, CS-004).
 *
 * El SERVIDOR no guarda sesiones: tras el login entrega al CLIENTE una cookie con un token
 * firmado con HMAC-SHA256. En cada petición se verifica la firma y la expiración, así
 * cualquier réplica del nodo SERVIDOR puede atender cualquier petición.
 *
 * La clave se toma de la variable de entorno APP_KEY. Si no existe, se genera una vez y se
 * guarda en la base (tabla app_keys), compartida por todas las réplicas del SERVIDOR.
 */
class Token
{
    private static $key = null;

    public static function sign(array $payload)
    {
        $body = self::base64url(json_encode($payload));
        return $body . '.' . self::base64url(hash_hmac('sha256', $body, self::key(), true));
    }

    /** Devuelve el contenido si la firma es válida y no expiró; si no, null */
    public static function verify($token)
    {
        if (!is_string($token) || substr_count($token, '.') !== 1 || strlen($token) > 2048) {
            return null;
        }
        [$body, $signature] = explode('.', $token);
        $expected = self::base64url(hash_hmac('sha256', $body, self::key(), true));
        if (!hash_equals($expected, $signature)) {
            return null;
        }
        $payload = json_decode(self::base64urlDecode($body), true);
        if (!is_array($payload) || !isset($payload['exp']) || !is_int($payload['exp']) || $payload['exp'] < time()) {
            return null;
        }
        return $payload;
    }

    private static function key()
    {
        if (self::$key === null) {
            $env = getenv('APP_KEY');
            self::$key = is_string($env) && strlen($env) >= 32 ? $env : self::keyFromDatabase();
        }
        return self::$key;
    }

    private static function keyFromDatabase()
    {
        $db = Database::getInstance()->getConnection();
        $db->exec('CREATE TABLE IF NOT EXISTS app_keys (id SMALLINT PRIMARY KEY CHECK (id = 1), secret VARCHAR(128) NOT NULL)');
        $insert = $db->prepare('INSERT INTO app_keys (id, secret) VALUES (1, :secret) ON CONFLICT (id) DO NOTHING');
        $insert->execute(['secret' => bin2hex(random_bytes(32))]);
        return (string) $db->query('SELECT secret FROM app_keys WHERE id = 1')->fetchColumn();
    }

    private static function base64url($data)
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64urlDecode($data)
    {
        return (string) base64_decode(strtr($data, '-_', '+/'), true);
    }
}
