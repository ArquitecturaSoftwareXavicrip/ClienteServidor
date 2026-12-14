<?php
/**
 * Configuración de Base de Datos
 * 
 * Este archivo maneja la conexión al servidor de base de datos PostgreSQL.
 * Demuestra la parte SERVIDOR de la arquitectura Cliente-Servidor.
 * Agregar configuraciones adicionales según sea necesario.
 */

class Database {
    private static $instance = null;
    private $connection;
    
    // Configuración de conexión - SERVIDOR
    // Cada valor puede cambiarse con una variable de entorno (despliegue en dos nodos);
    // sin ellas se usan los valores locales originales.

    /**
     * Constructor privado para implementar patrón Singleton
     * Solo permite una conexión a la base de datos
     */
    private function __construct() {
        try {
            $host = getenv('DB_HOST') ?: 'localhost';
            $port = getenv('DB_PORT') ?: '5432';
            $name = getenv('DB_NAME') ?: 'gimnasio_db';
            // Sin usuario fijo en el código (T4): se toma del entorno o del usuario del sistema
            $user = getenv('DB_USER') ?: (getenv('USER') ?: 'postgres');
            $secret = getenv('DB_PASS') ?: '';

            $dsn = "pgsql:host=" . $host . ";port=" . $port . ";dbname=" . $name;
            $this->connection = new PDO($dsn, $user, $secret, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
        } catch (PDOException $e) {
            // El detalle (host, usuario) queda solo en el log del SERVIDOR; el CLIENTE ve un mensaje genérico
            require_once __DIR__ . '/AppLog.php';
            AppLog::fail(503, 'El servidor de base de datos no está disponible', 'Conexión a PostgreSQL fallida: ' . $e->getMessage());
        }
    }
    
    /**
     * Obtiene la instancia única de la conexión (Singleton)
     * 
     * @return Database Instancia de la conexión
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Obtiene la conexión PDO
     * 
     * @return PDO Conexión a la base de datos
     */
    public function getConnection() {
        return $this->connection;
    }
    
    /**
     * Previene la clonación de la instancia
     */
    private function __clone() {}
    
    /**
     * Previene la deserialización de la instancia
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

