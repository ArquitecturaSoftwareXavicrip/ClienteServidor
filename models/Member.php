<?php

declare(strict_types=1);

/**
 * Modelo de Miembro (acceso a datos PostgreSQL vía PDO).
 */
class Member
{
    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    /**
     * Obtiene todos los miembros con su fecha máxima de cobertura de membresía.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        $sql = 'SELECT m.*,
                       MAX(p.coverage_end_date) AS latest_coverage_end
                FROM members m
                LEFT JOIN payments p ON p.member_id = m.id
                GROUP BY m.id
                ORDER BY m.created_at DESC, m.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Obtiene un miembro por su ID.
     *
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $stmt = $this->db->prepare('SELECT * FROM members WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Crea un nuevo miembro en PostgreSQL.
     *
     * @param array{name: string, email: string, phone: ?string, registration_date: string} $data
     */
    public function create(array $data): int
    {
        $sql = 'INSERT INTO members (name, email, phone, registration_date)
                VALUES (:name, :email, :phone, :registration_date)';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'phone' => $data['phone'] !== '' ? $data['phone'] : null,
            'registration_date' => $data['registration_date'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza un miembro existente.
     *
     * @param array{name: string, email: string, phone: ?string, registration_date: string, status: string} $data
     */
    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE members
                SET name = :name,
                    email = :email,
                    phone = :phone,
                    registration_date = :registration_date,
                    status = :status
                WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'phone' => $data['phone'] !== '' ? $data['phone'] : null,
            'registration_date' => $data['registration_date'],
            'status' => $data['status'],
        ]);
    }

    /**
     * Elimina un miembro por ID.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM members WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Verifica si un email ya existe en la tabla members.
     */
    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM members WHERE LOWER(email) = LOWER(:email)';
        $params = ['email' => $email];

        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }
}
