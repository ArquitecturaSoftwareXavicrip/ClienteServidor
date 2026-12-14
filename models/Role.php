<?php
// SERVIDOR: Modelo Role - Gestiona roles y permisos modulares en PostgreSQL

require_once __DIR__ . '/../config/database.php';

class Role
{
    public const ADMIN_ROLE_NAME = 'Administrador';

    public const STATUSES = [
        'active' => 'Activo',
        'inactive' => 'Inactivo',
    ];

    public const AVAILABLE_MODULES = [
        'member' => 'Miembros',
        'class' => 'Clases',
        'payment' => 'Pagos',
        'routine' => 'Rutinas',
        'service' => 'Servicios',
        'locker' => 'Casilleros',
        'diet' => 'Alimentación',
        'user' => 'Usuarios',
        'role' => 'Roles',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * SERVIDOR: Convierte una cadena de permisos en claves de módulos válidas.
     *
     * @return array<int, string>
     */
    public static function parsePermissions(string $raw): array
    {
        $trimmed = trim($raw);
        if ($trimmed === '*') {
            return array_keys(self::AVAILABLE_MODULES);
        }

        if ($trimmed === '') {
            return [];
        }

        $items = array_map('trim', explode(',', $trimmed));
        $validKeys = array_keys(self::AVAILABLE_MODULES);
        $selected = [];

        foreach ($items as $item) {
            if (in_array($item, $validKeys, true) && !in_array($item, $selected, true)) {
                $selected[] = $item;
            }
        }

        return $selected;
    }

    /**
     * SERVIDOR: Serializa una lista de módulos permitidos ordenados canónicamente.
     *
     * @param array<int, string> $modules
     */
    public static function formatPermissions(array $modules): string
    {
        $filtered = [];
        foreach (array_keys(self::AVAILABLE_MODULES) as $moduleKey) {
            if (in_array($moduleKey, $modules, true)) {
                $filtered[] = $moduleKey;
            }
        }

        return implode(',', $filtered);
    }

    /**
     * SERVIDOR: Verifica si un registro de rol corresponde al rol Administrador.
     *
     * @param array<string, mixed> $role
     */
    public static function isAdminRole(array $role): bool
    {
        return strtolower(trim((string) ($role['name'] ?? ''))) === strtolower(self::ADMIN_ROLE_NAME);
    }

    /**
     * SERVIDOR: Obtiene todos los roles junto con el conteo de usuarios asignados.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        $sql = 'SELECT r.id, r.name, r.description, r.permissions, r.status, r.created_at, '
            . 'COALESCE(uc.user_count, 0) AS user_count '
            . 'FROM roles r '
            . 'LEFT JOIN (SELECT role_id, COUNT(*) AS user_count FROM users GROUP BY role_id) uc '
            . 'ON uc.role_id = r.id '
            . 'ORDER BY r.id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * SERVIDOR: Obtiene solo los roles activos para asignación en formularios de usuario.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActive(): array
    {
        $sql = 'SELECT id, name, description, permissions, status '
            . 'FROM roles WHERE status = :status ORDER BY id ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':status' => 'active']);

        return $stmt->fetchAll();
    }

    /**
     * SERVIDOR: Obtiene un rol específico por su identificador.
     *
     * @return array<string, mixed>|null
     */
    public function getById(int $id): ?array
    {
        $sql = 'SELECT id, name, description, permissions, status, created_at '
            . 'FROM roles WHERE id = :id LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    /**
     * SERVIDOR: Verifica unicidad del nombre de rol (insensible a mayúsculas).
     */
    public function nameExists(string $name, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM roles WHERE LOWER(name) = LOWER(:name)';
        $params = [':name' => trim($name)];

        if ($excludeId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * SERVIDOR: Verifica si existen usuarios asignados al rol.
     */
    public function hasUsers(int $id): bool
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE role_id = :role_id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':role_id' => $id]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * SERVIDOR: Crea un nuevo rol y devuelve su ID generado.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $sql = 'INSERT INTO roles (name, description, permissions, status) '
            . 'VALUES (:name, :description, :permissions, :status) RETURNING id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':name' => trim((string) $data['name']),
            ':description' => trim((string) ($data['description'] ?? '')),
            ':permissions' => (string) ($data['permissions'] ?? ''),
            ':status' => (string) ($data['status'] ?? 'active'),
        ]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * SERVIDOR: Actualiza los datos de un rol existente.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE roles '
            . 'SET name = :name, description = :description, permissions = :permissions, status = :status '
            . 'WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':id' => $id,
            ':name' => trim((string) $data['name']),
            ':description' => trim((string) ($data['description'] ?? '')),
            ':permissions' => (string) ($data['permissions'] ?? ''),
            ':status' => (string) ($data['status'] ?? 'active'),
        ]);
    }

    /**
     * SERVIDOR: Elimina un rol por ID.
     */
    public function delete(int $id): bool
    {
        $sql = 'DELETE FROM roles WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([':id' => $id]);
    }
}
