<?php

declare(strict_types=1);

/**
 * Configuración de Base de Datos (PostgreSQL vía PDO).
 *
 * Lee credenciales exclusivamente desde variables de entorno (o archivo .env local
 * no versionado en Git) y evita exponer excepciones internas al cliente.
 */
class Database
{
    private static ?self $instance = null;
    private static ?PDO $testingConnection = null;
    private PDO $connection;

    /**
     * Constructor privado para implementar el patrón Singleton.
     */
    private function __construct()
    {
        if (self::$testingConnection instanceof PDO) {
            $this->connection = self::$testingConnection;
            return;
        }

        $host = Env::get('DB_HOST', '127.0.0.1');
        $port = Env::get('DB_PORT', '5432');
        $dbName = Env::get('DB_NAME', 'gimnasio_db');
        $user = Env::get('DB_USER', 'postgres');
        $pass = Env::get('DB_PASS', '');

        try {
            $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $host, $port, $dbName);
            $this->connection = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            error_log(
                sprintf(
                    '[Proyecto-Gym] Error de conexión a PostgreSQL (%s:%s/%s): %s',
                    $host,
                    $port,
                    $dbName,
                    (string) $e->getCode()
                )
            );
            throw new RuntimeException('No se pudo establecer conexión con la base de datos.');
        }
    }

    /**
     * Obtiene la instancia única de la conexión (Singleton).
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Obtiene la conexión PDO activa.
     */
    public function getConnection(): PDO
    {
        return $this->connection;
    }

    /**
     * Permite inyectar una conexión PDO controlada durante pruebas automatizadas.
     */
    public static function setConnectionForTesting(?PDO $connection): void
    {
        self::$testingConnection = $connection;
        self::$instance = null;
    }

    /**
     * Reinicia el Singleton (útil entre casos de prueba).
     */
    public static function resetInstance(): void
    {
        self::$instance = null;
    }

    /**
     * Previene la clonación de la instancia.
     */
    private function __clone()
    {
    }

    /**
     * Previene la deserialización de la instancia.
     */
    public function __wakeup(): void
    {
        throw new RuntimeException('Cannot unserialize singleton');
    }
}
