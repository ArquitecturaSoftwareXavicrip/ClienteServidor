<?php

/**
 * Configuración de Base de Datos
 *
 * Este archivo maneja la conexión al servidor de base de datos PostgreSQL.
 * Demuestra la parte SERVIDOR de la arquitectura Cliente-Servidor.
 *
 * Los datos de conexión se leen de VARIABLES DE ENTORNO (getenv) para:
 *  - No dejar credenciales escritas en el código fuente.
 *  - Poder apuntar a otro nodo (por ejemplo, un servidor de BD en otra IP)
 *    sin modificar el código: solo se cambia el entorno del SERVIDOR.
 *
 * Variables soportadas (con su valor por defecto):
 *   DB_HOST = localhost
 *   DB_PORT = 5432
 *   DB_NAME = gimnasio_db
 *   DB_USER = postgres
 *   DB_PASS = (vacío)
 */

class Database
{
    /** @var Database|null */
    private static $instance = null;

    /** @var PDO */
    private $connection;

    /**
     * Constructor privado para implementar patrón Singleton
     * Solo permite una conexión a la base de datos
     */
    private function __construct()
    {
        // SERVIDOR: Lee la configuración del entorno del nodo donde se ejecuta PHP
        $host = self::env('DB_HOST', 'localhost');
        $port = self::env('DB_PORT', '5432');
        $name = self::env('DB_NAME', 'gimnasio_db');
        $user = self::env('DB_USER', 'postgres');
        $pass = self::env('DB_PASS', '');

        try {
            $dsn = "pgsql:host=" . $host . ";port=" . $port . ";dbname=" . $name;
            $this->connection = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
        } catch (PDOException $e) {
            die("Error de conexión al servidor de base de datos: " . $e->getMessage());
        }
    }

    /**
     * SERVIDOR: Lee una variable de entorno o devuelve un valor por defecto
     *
     * @param string $key Nombre de la variable de entorno
     * @param string $default Valor usado si la variable no existe o está vacía
     * @return string
     */
    private static function env(string $key, string $default): string
    {
        $value = getenv($key);
        return ($value === false || $value === '') ? $default : $value;
    }

    /**
     * Obtiene la instancia única de la conexión (Singleton)
     *
     * @return Database Instancia de la conexión
     */
    public static function getInstance()
    {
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
    public function getConnection()
    {
        return $this->connection;
    }

    /**
     * Previene la clonación de la instancia
     */
    private function __clone()
    {
    }

    /**
     * Previene la deserialización de la instancia
     */
    public function __wakeup()
    {
        throw new Exception("Cannot unserialize singleton");
    }
}
