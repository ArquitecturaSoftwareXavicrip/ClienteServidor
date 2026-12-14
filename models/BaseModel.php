<?php

/**
 * Modelo base para los módulos CRUD (Servicios, Casilleros, Rutinas, Accesos, Productos)
 *
 * Se ejecuta en el SERVIDOR. Centraliza el acceso a datos con prepared statements
 * y parámetros nombrados: los nombres de tabla y columnas salen de constantes
 * del propio modelo (lista blanca), nunca de datos enviados por el CLIENTE.
 */

require_once __DIR__ . '/../config/database.php';

abstract class BaseModel
{
    /** @var PDO */
    protected $db;

    public function __construct()
    {
        $database = Database::getInstance();
        $this->db = $database->getConnection();
    }

    /** Nombre de la tabla (constante del modelo, no viene del CLIENTE) */
    abstract protected function table(): string;

    /**
     * Columnas que se insertan/actualizan (lista blanca)
     *
     * @return string[]
     */
    abstract public function columns(): array;

    /** Consulta del listado; los modelos la sobrescriben para unir tablas (p. ej. el nombre del miembro) */
    protected function listSql(): string
    {
        return 'SELECT * FROM ' . $this->table() . ' ORDER BY id DESC';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        $stmt = $this->db->prepare($this->listSql());
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $stmt = $this->db->prepare('SELECT * FROM ' . $this->table() . ' WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /**
     * @param array<string, mixed> $data Datos ya validados por el controlador
     */
    public function create(array $data): int
    {
        $columns = $this->columns();
        $sql = 'INSERT INTO ' . $this->table() . ' (' . implode(', ', $columns) . ')'
            . ' VALUES (:' . implode(', :', $columns) . ') RETURNING id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($this->params($data));
        return (int) $stmt->fetchColumn();
    }

    /**
     * @param array<string, mixed> $data Datos ya validados por el controlador
     */
    public function update(int $id, array $data): bool
    {
        $sets = array_map(static function (string $column): string {
            return $column . ' = :' . $column;
        }, $this->columns());
        $sql = 'UPDATE ' . $this->table() . ' SET ' . implode(', ', $sets) . ' WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        $params = $this->params($data);
        $params[':id'] = $id;
        return $stmt->execute($params);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM ' . $this->table() . ' WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * ¿Existe otro registro con ese valor? (para reglas de unicidad en el SERVIDOR)
     *
     * @param mixed $value
     */
    public function existsWhere(string $column, $value, ?int $excludeId = null): bool
    {
        if (!in_array($column, $this->columns(), true)) {
            throw new InvalidArgumentException('Columna no permitida: ' . $column);
        }
        $sql = 'SELECT 1 FROM ' . $this->table() . ' WHERE ' . $column . ' = :value AND id <> :exclude LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':value' => $value, ':exclude' => $excludeId ?? 0]);
        return $stmt->fetchColumn() !== false;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function params(array $data): array
    {
        $params = [];
        foreach ($this->columns() as $column) {
            $params[':' . $column] = $data[$column] ?? null;
        }
        return $params;
    }
}
