<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../config/database.php';

/**
 * Base para pruebas contra PostgreSQL: cada prueba arranca con el esquema y el catálogo limpios.
 */
abstract class DatabaseTestCase extends TestCase
{
    /** @var PDO */
    protected $db;

    protected function setUp(): void
    {
        // La prueba BORRA el esquema: solo se permite en una base cuyo nombre sea de pruebas
        if (substr((string) getenv('DB_NAME'), -5) !== '_test') {
            $this->markTestSkipped('Defina DB_NAME terminado en _test para las pruebas de base de datos');
        }
        $this->db = Database::getInstance()->getConnection();
        $this->db->exec('SET client_min_messages = warning; DROP SCHEMA public CASCADE; CREATE SCHEMA public;');
        $this->loadSql('schema.sql');
        $this->loadSql('exercises_seed.sql');
    }

    protected function loadSql(string $file): void
    {
        $path = __DIR__ . '/../database/' . $file;
        if (is_file($path)) {
            $this->db->exec(file_get_contents($path));
        }
    }

    protected function scalar(string $sql)
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchColumn();
    }
}
