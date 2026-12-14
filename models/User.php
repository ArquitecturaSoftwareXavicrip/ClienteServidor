<?php
// SERVIDOR: Modelo User - Gestiona usuarios del sistema en PostgreSQL

require_once __DIR__ . '/../config/database.php';

class User
{
    public const STATUSES = [
        'active' => 'Activo',
        'inactive' => 'Inactivo',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * SERVIDOR: Lista usuarios aplicando filtros opcionales de búsqueda, rol y estado.
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function getAll(array $filters = []): array
    {
        $sql = 'SELECT u.id, u.role_id, u.name, u.email, u.status, u.last_login_at, u.created_at, '
            . 'r.name AS role_name, r.status AS role_status, r.permissions AS role_permissions '
            . 'FROM users u '
            . 'INNER JOIN roles r ON r.id = u.role_id '
            . 'WHERE 1 = 1';

        $params = [];

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $sql .= ' AND (u.name ILIKE :search OR u.email ILIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }

        $roleId = (int) ($filters['role_id'] ?? 0);
        if ($roleId > 0) {
            $sql .= ' AND u.role_id = :role_id';
            $params[':role_id'] = $roleId;
        }

        $status = (string) ($filters['status'] ?? '');
        if ($status !== '' && array_key_exists($status, self::STATUSES)) {
            $sql .= ' AND u.status = :status';
            $params[':status'] = $status;
        }

        $sql .= ' ORDER BY u.id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * SERVIDOR: Obtiene un usuario por su ID junto con los datos de su rol.
     *
     * @return array<string, mixed>|null
     */
    public function getById(int $id): ?array
    {
        $sql = 'SELECT u.id, u.role_id, u.name, u.email, u.status, u.last_login_at, u.created_at, '
            . 'r.name AS role_name, r.status AS role_status, r.permissions AS role_permissions '
            . 'FROM users u '
            . 'INNER JOIN roles r ON r.id = u.role_id '
            . 'WHERE u.id = :id LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    /**
     * SERVIDOR: Busca un usuario por correo electrónico para autenticación.
     *
     * @return array<string, mixed>|null
     */
    public function getByEmail(string $email): ?array
    {
        $sql = 'SELECT u.id, u.role_id, u.name, u.email, u.password_hash, u.status, '
            . 'u.last_login_at, u.created_at, '
            . 'r.name AS role_name, r.status AS role_status, r.permissions AS role_permissions '
            . 'FROM users u '
            . 'INNER JOIN roles r ON r.id = u.role_id '
            . 'WHERE LOWER(u.email) = LOWER(:email) LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':email' => trim($email)]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    /**
     * SERVIDOR: Comprueba si el correo ya existe en otro usuario.
     */
    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE LOWER(email) = LOWER(:email)';
        $params = [':email' => trim($email)];

        if ($excludeId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * SERVIDOR: Cuenta los usuarios activos que tienen el rol Administrador activo.
     */
    public function countActiveAdmins(?int $excludeUserId = null): int
    {
        $sql = 'SELECT COUNT(*) FROM users u '
            . 'INNER JOIN roles r ON r.id = u.role_id '
            . 'WHERE u.status = :user_status '
            . 'AND r.status = :role_status '
            . 'AND LOWER(r.name) = LOWER(:admin_role)';

        $params = [
            ':user_status' => 'active',
            ':role_status' => 'active',
            ':admin_role' => Role::ADMIN_ROLE_NAME,
        ];

        if ($excludeUserId !== null) {
            $sql .= ' AND u.id != :exclude_id';
            $params[':exclude_id'] = $excludeUserId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * SERVIDOR: Inserta un nuevo usuario y retorna su identificador.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $sql = 'INSERT INTO users (role_id, name, email, password_hash, status) '
            . 'VALUES (:role_id, :name, :email, :password_hash, :status) RETURNING id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':role_id' => (int) $data['role_id'],
            ':name' => trim((string) $data['name']),
            ':email' => strtolower(trim((string) $data['email'])),
            ':password_hash' => (string) $data['password_hash'],
            ':status' => (string) ($data['status'] ?? 'active'),
        ]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * SERVIDOR: Actualiza un usuario y opcionalmente su hash de contraseña.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $params = [
            ':id' => $id,
            ':role_id' => (int) $data['role_id'],
            ':name' => trim((string) $data['name']),
            ':email' => strtolower(trim((string) $data['email'])),
            ':status' => (string) ($data['status'] ?? 'active'),
        ];

        if (!empty($data['password_hash'])) {
            $sql = 'UPDATE users '
                . 'SET role_id = :role_id, name = :name, email = :email, '
                . 'password_hash = :password_hash, status = :status '
                . 'WHERE id = :id';
            $params[':password_hash'] = (string) $data['password_hash'];
        } else {
            $sql = 'UPDATE users '
                . 'SET role_id = :role_id, name = :name, email = :email, status = :status '
                . 'WHERE id = :id';
        }

        $stmt = $this->db->prepare($sql);

        return $stmt->execute($params);
    }

    /**
     * SERVIDOR: Registra la fecha y hora del último inicio de sesión exitoso.
     */
    public function updateLastLogin(int $id): bool
    {
        $sql = 'UPDATE users SET last_login_at = CURRENT_TIMESTAMP WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([':id' => $id]);
    }

    /**
     * SERVIDOR: Elimina un usuario por su identificador.
     */
    public function delete(int $id): bool
    {
        $sql = 'DELETE FROM users WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([':id' => $id]);
    }
}
