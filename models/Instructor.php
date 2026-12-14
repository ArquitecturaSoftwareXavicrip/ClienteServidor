<?php

declare(strict_types=1);

/**
 * Modelo de Instructor (completado según ADR-003).
 *
 * Se relaciona con classes (y posteriormente con workout_routines).
 * No se relaciona con dietas según decisión aprobada.
 */
class Instructor
{
    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    /**
     * Obtiene todos los instructores con conteo de clases asignadas.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        $sql = 'SELECT i.*,
                       u.email AS linked_user_email,
                       COUNT(c.id) AS classes_count
                FROM instructors i
                LEFT JOIN users u ON i.user_id = u.id
                LEFT JOIN classes c ON c.instructor_id = i.id
                GROUP BY i.id, u.email
                ORDER BY i.status ASC, i.name ASC, i.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Obtiene únicamente los instructores activos (para formularios de asignación).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActive(): array
    {
        $sql = "SELECT id, name, email, specialization
                FROM instructors
                WHERE status = 'active'
                ORDER BY name ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Obtiene un instructor por su ID.
     *
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $sql = 'SELECT i.*, u.email AS linked_user_email
                FROM instructors i
                LEFT JOIN users u ON i.user_id = u.id
                WHERE i.id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Crea un nuevo instructor en PostgreSQL.
     *
     * @param array{
     *     user_id: ?int,
     *     name: string,
     *     email: string,
     *     phone: ?string,
     *     specialization: ?string,
     *     hire_date: string
     * } $data
     */
    public function create(array $data): int
    {
        $sql = 'INSERT INTO instructors (user_id, name, email, phone, specialization, hire_date)
                VALUES (:user_id, :name, :email, :phone, :specialization, :hire_date)';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'user_id' => $data['user_id'],
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'phone' => $data['phone'] !== '' ? $data['phone'] : null,
            'specialization' => $data['specialization'] !== '' ? $data['specialization'] : null,
            'hire_date' => $data['hire_date'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza un instructor existente.
     *
     * @param array{
     *     user_id: ?int,
     *     name: string,
     *     email: string,
     *     phone: ?string,
     *     specialization: ?string,
     *     hire_date: string,
     *     status: string
     * } $data
     */
    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE instructors
                SET user_id = :user_id,
                    name = :name,
                    email = :email,
                    phone = :phone,
                    specialization = :specialization,
                    hire_date = :hire_date,
                    status = :status,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'user_id' => $data['user_id'],
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'phone' => $data['phone'] !== '' ? $data['phone'] : null,
            'specialization' => $data['specialization'] !== '' ? $data['specialization'] : null,
            'hire_date' => $data['hire_date'],
            'status' => $data['status'],
        ]);
    }

    /**
     * Cambia el estado del instructor (desactivación/activación lógica sin perder historial).
     */
    public function updateStatus(int $id, string $status): bool
    {
        $sql = 'UPDATE instructors
                SET status = :status,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'status' => $status,
        ]);
    }

    /**
     * Verifica si un correo ya existe en la tabla instructors.
     */
    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM instructors WHERE LOWER(email) = LOWER(:email)';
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
     * Verifica si un user_id ya está vinculado a otro instructor.
     */
    public function userIdLinked(int $userId, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM instructors WHERE user_id = :user_id';
        $params = ['user_id' => $userId];

        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }
}
