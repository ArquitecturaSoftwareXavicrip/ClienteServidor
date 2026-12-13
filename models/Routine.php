<?php
/**
 * Modelo de Rutina de Ejercicios
 *
 * Este modelo representa la capa de acceso a datos para las rutinas de entrenamiento.
 * Se ejecuta en el SERVIDOR y se comunica con PostgreSQL mediante prepared statements PDO.
 */

require_once __DIR__ . '/../config/database.php';

class Routine
{
    /** @var array<int, string> */
    public const GOALS = [
        'Fuerza',
        'Hipertrofia',
        'Pérdida de peso',
        'Resistencia',
        'Flexibilidad',
        'General',
    ];

    /** @var array<int, string> */
    public const DIFFICULTIES = [
        'Principiante',
        'Intermedio',
        'Avanzado',
    ];

    /** @var array<string, string> */
    public const STATUSES = [
        'active' => 'Activa',
        'inactive' => 'Inactiva',
    ];

    private PDO $db;

    public function __construct()
    {
        $database = Database::getInstance();
        $this->db = $database->getConnection();
    }

    /**
     * Obtiene todas las rutinas desde el SERVIDOR aplicando filtros opcionales.
     *
     * @param array<string, mixed> $filters Filtros opcionales (difficulty, status, member_id)
     * @return array<int, array<string, mixed>> Lista de rutinas con miembro y conteo de ejercicios
     */
    public function getAll(array $filters = []): array
    {
        $sql = "SELECT r.*, m.name AS member_name,
                       COALESCE(ec.exercise_count, 0) AS exercise_count
                FROM routines r
                LEFT JOIN members m ON r.member_id = m.id
                LEFT JOIN (
                    SELECT routine_id, COUNT(*) AS exercise_count
                    FROM routine_exercises
                    GROUP BY routine_id
                ) ec ON ec.routine_id = r.id";

        $conditions = [];
        $params = [];

        if (!empty($filters['difficulty'])) {
            $conditions[] = 'r.difficulty = :difficulty';
            $params['difficulty'] = $filters['difficulty'];
        }

        if (!empty($filters['status'])) {
            $conditions[] = 'r.status = :status';
            $params['status'] = $filters['status'];
        }

        if (isset($filters['member_id']) && $filters['member_id'] !== '') {
            if ($filters['member_id'] === 'general') {
                $conditions[] = 'r.member_id IS NULL';
            } else {
                $conditions[] = 'r.member_id = :member_id';
                $params['member_id'] = (int) $filters['member_id'];
            }
        }

        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY r.created_at DESC, r.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Obtiene una rutina por su ID desde el SERVIDOR.
     *
     * @param int $id ID de la rutina
     * @return array<string, mixed>|false Datos de la rutina o false si no existe
     */
    public function getById(int $id)
    {
        $sql = "SELECT r.*, m.name AS member_name,
                       COALESCE(ec.exercise_count, 0) AS exercise_count
                FROM routines r
                LEFT JOIN members m ON r.member_id = m.id
                LEFT JOIN (
                    SELECT routine_id, COUNT(*) AS exercise_count
                    FROM routine_exercises
                    GROUP BY routine_id
                ) ec ON ec.routine_id = r.id
                WHERE r.id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Crea una nueva rutina en el SERVIDOR de base de datos.
     *
     * @param array<string, mixed> $data Datos validados de la rutina
     * @return int ID de la rutina creada
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO routines (
                    member_id, name, goal, difficulty, duration_minutes, frequency, description, status
                ) VALUES (
                    :member_id, :name, :goal, :difficulty, :duration_minutes, :frequency, :description, :status
                )";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'member_id' => $data['member_id'],
            'name' => $data['name'],
            'goal' => $data['goal'],
            'difficulty' => $data['difficulty'],
            'duration_minutes' => (int) $data['duration_minutes'],
            'frequency' => $data['frequency'],
            'description' => $data['description'],
            'status' => $data['status'] ?? 'active',
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza una rutina existente en el SERVIDOR de base de datos.
     *
     * @param int $id ID de la rutina
     * @param array<string, mixed> $data Datos validados actualizados
     * @return bool True si se actualizó correctamente
     */
    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE routines
                SET member_id = :member_id,
                    name = :name,
                    goal = :goal,
                    difficulty = :difficulty,
                    duration_minutes = :duration_minutes,
                    frequency = :frequency,
                    description = :description,
                    status = :status
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'member_id' => $data['member_id'],
            'name' => $data['name'],
            'goal' => $data['goal'],
            'difficulty' => $data['difficulty'],
            'duration_minutes' => (int) $data['duration_minutes'],
            'frequency' => $data['frequency'],
            'description' => $data['description'],
            'status' => $data['status'] ?? 'active',
        ]);
    }

    /**
     * Elimina una rutina del SERVIDOR (PostgreSQL elimina en cascada sus ejercicios).
     *
     * @param int $id ID de la rutina
     * @return bool True si se eliminó correctamente
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM routines WHERE id = :id');

        return $stmt->execute(['id' => $id]);
    }
}
