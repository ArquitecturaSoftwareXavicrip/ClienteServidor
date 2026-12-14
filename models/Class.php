<?php

declare(strict_types=1);

/**
 * Modelo de Clase de entrenamiento (integrado con instructors según ADR-003).
 */
class ClassModel
{
    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    /**
     * Obtiene todas las clases junto con los datos del instructor asignado (si existe).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        $sql = 'SELECT c.*,
                       i.name AS instructor_record_name,
                       i.specialization AS instructor_specialization,
                       i.status AS instructor_status
                FROM classes c
                LEFT JOIN instructors i ON c.instructor_id = i.id
                ORDER BY c.schedule_time ASC, c.id ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Obtiene una clase por ID.
     *
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $sql = 'SELECT c.*, i.name AS instructor_record_name
                FROM classes c
                LEFT JOIN instructors i ON c.instructor_id = i.id
                WHERE c.id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Obtiene las clases asociadas a un instructor específico.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getByInstructorId(int $instructorId): array
    {
        $sql = 'SELECT * FROM classes WHERE instructor_id = :instructor_id ORDER BY schedule_time ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['instructor_id' => $instructorId]);

        return $stmt->fetchAll();
    }

    /**
     * Crea una nueva clase.
     *
     * @param array{
     *     name: string,
     *     instructor: string,
     *     instructor_id: ?int,
     *     schedule_time: string,
     *     schedule_days: string,
     *     capacity: int,
     *     description: ?string
     * } $data
     */
    public function create(array $data): int
    {
        $sql = 'INSERT INTO classes (
                    name, instructor, instructor_id, schedule_time, schedule_days, capacity, description
                ) VALUES (
                    :name, :instructor, :instructor_id, :schedule_time, :schedule_days, :capacity, :description
                )';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'name' => $data['name'],
            'instructor' => $data['instructor'],
            'instructor_id' => $data['instructor_id'],
            'schedule_time' => $data['schedule_time'],
            'schedule_days' => $data['schedule_days'],
            'capacity' => $data['capacity'],
            'description' => $data['description'] !== '' ? $data['description'] : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza una clase existente.
     *
     * @param array{
     *     name: string,
     *     instructor: string,
     *     instructor_id: ?int,
     *     schedule_time: string,
     *     schedule_days: string,
     *     capacity: int,
     *     description: ?string
     * } $data
     */
    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE classes
                SET name = :name,
                    instructor = :instructor,
                    instructor_id = :instructor_id,
                    schedule_time = :schedule_time,
                    schedule_days = :schedule_days,
                    capacity = :capacity,
                    description = :description
                WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'name' => $data['name'],
            'instructor' => $data['instructor'],
            'instructor_id' => $data['instructor_id'],
            'schedule_time' => $data['schedule_time'],
            'schedule_days' => $data['schedule_days'],
            'capacity' => $data['capacity'],
            'description' => $data['description'] !== '' ? $data['description'] : null,
        ]);
    }

    /**
     * Elimina una clase por ID.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM classes WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }
}
