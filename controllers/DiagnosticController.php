<?php

/**
 * Controlador de Diagnóstico de Nodos
 *
 * Muestra qué nodo atendió la petición (IP del SERVIDOR) y desde dónde llegó
 * (IP del CLIENTE o del proxy del nodo cliente). Sirve para demostrar el
 * despliegue Cliente-Servidor en dos nodos con IPs distintas.
 *
 * Por seguridad solo está activo si la variable de entorno
 * APP_DIAGNOSTICS=on (expone IPs internas de la red).
 */

require_once __DIR__ . '/../config/database.php';

class DiagnosticController
{
    /**
     * Maneja la petición GET del CLIENTE para ver el diagnóstico de nodos
     */
    public function index(): void
    {
        // SERVIDOR: El diagnóstico solo se muestra si está habilitado en el entorno
        if (getenv('APP_DIAGNOSTICS') !== 'on') {
            http_response_code(404);
            die('Diagnóstico deshabilitado (defina APP_DIAGNOSTICS=on en el SERVIDOR)');
        }

        // SERVIDOR: Datos del nodo que procesa la petición
        $serverNode = [
            'hostname' => (string) gethostname(),
            'server_addr' => $this->ipOrDash($_SERVER['SERVER_ADDR'] ?? null),
            'software' => (string) ($_SERVER['SERVER_SOFTWARE'] ?? '-'),
            'php_version' => PHP_VERSION
        ];

        // SERVIDOR: Datos de quién envió la petición (nodo cliente / navegador)
        // Las cabeceras X-* las agrega el proxy del nodo cliente; se validan como IP
        $clientNode = [
            'remote_addr' => $this->ipOrDash($_SERVER['REMOTE_ADDR'] ?? null),
            'client_node_addr' => $this->ipOrDash($_SERVER['HTTP_X_CLIENT_NODE_ADDR'] ?? null),
            'browser_addr' => $this->ipOrDash($_SERVER['HTTP_X_REAL_IP'] ?? null),
            'client_lan_ip' => $this->ipOrDash($_SERVER['HTTP_X_CLIENT_NODE_LAN_IP'] ?? null),
            'request_id' => defined('REQUEST_ID') ? (string) REQUEST_ID : '-',
            'host_header' => (string) ($_SERVER['HTTP_HOST'] ?? '-')
        ];

        // SERVIDOR: Datos de la conexión a la base de datos (sin credenciales)
        $database = [
            'host' => getenv('DB_HOST') !== false ? (string) getenv('DB_HOST') : 'localhost',
            'name' => getenv('DB_NAME') !== false ? (string) getenv('DB_NAME') : 'gimnasio_db',
            'version' => '-',
            'server_ip' => '-'
        ];
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT version() AS version, COALESCE(host(inet_server_addr()), 'socket') AS ip");
        $stmt->execute();
        $row = $stmt->fetch();
        if (is_array($row)) {
            $database['version'] = (string) $row['version'];
            $database['server_ip'] = (string) $row['ip'];
        }

        // SERVIDOR: Genera respuesta HTML para el CLIENTE
        require_once __DIR__ . '/../views/diagnostic/index.php';
    }

    /**
     * SERVIDOR: Devuelve la IP si es válida, o '-' si no lo es
     *
     * @param mixed $value Valor a validar
     * @return string
     */
    private function ipOrDash($value): string
    {
        if (!is_string($value)) {
            return '-';
        }
        return filter_var($value, FILTER_VALIDATE_IP) !== false ? $value : '-';
    }
}
