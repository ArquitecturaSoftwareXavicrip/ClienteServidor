<?php
/**
 * Chequeo de salud del nodo SERVIDOR (CS-004 / ADR-11).
 * Lo usan Docker (healthcheck) y el balanceo del nodo CLIENTE para saber si esta réplica
 * puede atender: responde 200 si PHP y la base de datos funcionan, 503 si no.
 * No necesita sesión y no muestra datos.
 */

require_once dirname(__DIR__) . '/config/AppLog.php';
header('X-Request-ID: ' . AppLog::requestId());
header('Content-Type: text/plain; charset=UTF-8');
header('Cache-Control: no-store');

try {
    $dsn = 'pgsql:host=' . (getenv('DB_HOST') ?: 'localhost') . ';port=' . (getenv('DB_PORT') ?: '5432')
        . ';dbname=' . (getenv('DB_NAME') ?: 'gimnasio_db');
    $db = new PDO($dsn, getenv('DB_USER') ?: (getenv('USER') ?: 'postgres'), getenv('DB_PASS') ?: '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 2,
    ]);
    $db->query('SELECT 1');
    echo 'ok ' . gethostname() . "\n";
} catch (Throwable $e) {
    AppLog::write('error', 'Chequeo de salud fallido: ' . $e->getMessage());
    http_response_code(503);
    echo "base de datos no disponible\n";
}
