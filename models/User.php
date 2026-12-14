<?php

declare(strict_types=1);

/**
 * Modelo de Usuario del sistema (Autenticación y RBAC).
 */
class User
{
    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    /**
     * Obtiene todos los usuarios sin exponer el hash de contraseña.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        $sql = 'SELECT id, full_name, email, role, status, last_login_at, created_at, updated_at
                FROM users
                ORDER BY created_at DESC, id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Obtiene un usuario por ID (sin password_hash).
     *
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $sql = 'SELECT id, full_name, email, role, status, last_login_at, created_at, updated_at
                FROM users
                WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Obtiene un usuario por correo electrónico incluyendo password_hash para verificación de login.
     *
     * @return array<string, mixed>|false
     */
    public function findByEmailForAuth(string $email)
    {
        $sql = 'SELECT id, full_name, email, password_hash, role, status
                FROM users
                WHERE LOWER(email) = LOWER(:email)
                LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['email' => $email]);

        return $stmt->fetch();
    }

    /**
     * Verifica si un correo ya está registrado.
     */
    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE LOWER(email) = LOWER(:email)';
        $params = ['email' => $email];

        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Crea un usuario almacenando la contraseña únicamente mediante password_hash().
     *
     * @param array{full_name: string, email: string, password: string, role: string, status?: string} $data
     */
    public function create(array $data): int
    {
        $sql = 'INSERT INTO users (full_name, email, password_hash, role, status)
                VALUES (:full_name, :email, :password_hash, :role, :status)';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'full_name' => $data['full_name'],
            'email' => strtolower($data['email']),
            'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            'role' => $data['role'],
            'status' => $data['status'] ?? 'active',
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza un usuario (y opcionalmente su contraseña).
     *
     * @param array{full_name: string, email: string, role: string, status: string, password?: string} $data
     */
    public function update(int $id, array $data): bool
    {
        if (isset($data['password']) && $data['password'] !== '') {
            $sql = 'UPDATE users
                    SET full_name = :full_name,
                        email = :email,
                        role = :role,
                        status = :status,
                        password_hash = :password_hash,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = :id';
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                'id' => $id,
                'full_name' => $data['full_name'],
                'email' => strtolower($data['email']),
                'role' => $data['role'],
                'status' => $data['status'],
                'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            ]);
        }

        $sql = 'UPDATE users
                SET full_name = :full_name,
                    email = :email,
                    role = :role,
                    status = :status,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'full_name' => $data['full_name'],
            'email' => strtolower($data['email']),
            'role' => $data['role'],
            'status' => $data['status'],
        ]);
    }

    /**
     * Cambia el estado de activación de un usuario.
     */
    public function updateStatus(int $id, string $status): bool
    {
        $sql = 'UPDATE users
                SET status = :status, updated_at = CURRENT_TIMESTAMP
                WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'status' => $status,
        ]);
    }

    /**
     * Actualiza la marca temporal del último inicio de sesión.
     */
    public function touchLastLogin(int $id): bool
    {
        $sql = 'UPDATE users SET last_login_at = CURRENT_TIMESTAMP WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute(['id' => $id]);
    }

    /**
     * Cuenta cuántos administradores activos existen en el sistema.
     */
    public function countActiveAdmins(): int
    {
        $sql = "SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'active'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * Obtiene usuarios activos con rol instructor para enlace opcional en instructores.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActiveInstructorUsers(): array
    {
        $sql = "SELECT id, full_name, email
                FROM users
                WHERE role = 'instructor' AND status = 'active'
                ORDER BY full_name ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
