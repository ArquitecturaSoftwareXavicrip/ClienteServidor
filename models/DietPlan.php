<?php
/**
 * Modelo de Plan de Alimentación
 *
 * Capa de acceso a datos para los planes de dieta semanal.
 * Se ejecuta en el SERVIDOR y se comunica con PostgreSQL mediante prepared statements PDO.
 */

require_once __DIR__ . '/../config/database.php';

class DietPlan
{
    /** @var array<int, string> */
    public const GOALS = [
        'Pérdida de peso',
        'Ganancia muscular',
        'Mantenimiento',
        'Definición',
        'Salud general',
    ];

    /** @var array<string, string> */
    public const STATUSES = [
        'active' => 'Activo',
        'inactive' => 'Inactivo',
    ];

    public const MIN_CALORIES = 500;
    public const MAX_CALORIES = 10000;

    private PDO $db;

    public function __construct()
    {
        $database = Database::getInstance();
        $this->db = $database->getConnection();
    }

    /**
     * Obtiene los planes con miembro y cantidad de comidas, aplicando filtros opcionales.
     *
     * @param array<string, mixed> $filters Filtros opcionales (goal, status, member_id)
     * @return array<int, array<string, mixed>>
     */
    public function getAll(array $filters = []): array
    {
        $sql = "SELECT p.*, m.name AS member_name,
                       COALESCE(mc.meal_count, 0) AS meal_count
                FROM diet_plans p
                LEFT JOIN members m ON p.member_id = m.id
                LEFT JOIN (
                    SELECT plan_id, COUNT(*) AS meal_count
                    FROM diet_meals
                    GROUP BY plan_id
                ) mc ON mc.plan_id = p.id";

        $conditions = [];
        $params = [];

        if (!empty($filters['goal'])) {
            $conditions[] = 'p.goal = :goal';
            $params['goal'] = $filters['goal'];
        }

        if (!empty($filters['status'])) {
            $conditions[] = 'p.status = :status';
            $params['status'] = $filters['status'];
        }

        if (isset($filters['member_id']) && $filters['member_id'] !== '') {
            if ($filters['member_id'] === 'general') {
                $conditions[] = 'p.member_id IS NULL';
            } else {
                $conditions[] = 'p.member_id = :member_id';
                $params['member_id'] = (int) $filters['member_id'];
            }
        }

        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY p.created_at DESC, p.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Obtiene un plan por ID.
     *
     * @param int $id
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $sql = "SELECT p.*, m.name AS member_name,
                       COALESCE(mc.meal_count, 0) AS meal_count
                FROM diet_plans p
                LEFT JOIN members m ON p.member_id = m.id
                LEFT JOIN (
                    SELECT plan_id, COUNT(*) AS meal_count
                    FROM diet_meals
                    GROUP BY plan_id
                ) mc ON mc.plan_id = p.id
                WHERE p.id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Crea un plan.
     *
     * @param array<string, mixed> $data Datos validados
     * @return int ID del plan creado
     */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO diet_plans (member_id, name, goal, daily_calories, description, status)
             VALUES (:member_id, :name, :goal, :daily_calories, :description, :status)"
        );
        $stmt->execute($this->bind($data));

        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza un plan.
     *
     * @param int $id
     * @param array<string, mixed> $data Datos validados
     * @return bool
     */
    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE diet_plans
             SET member_id = :member_id,
                 name = :name,
                 goal = :goal,
                 daily_calories = :daily_calories,
                 description = :description,
                 status = :status
             WHERE id = :id"
        );

        return $stmt->execute($this->bind($data) + ['id' => $id]);
    }

    /**
     * Elimina un plan (PostgreSQL elimina en cascada sus comidas).
     *
     * @param int $id
     * @return bool True si se eliminó una fila
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM diet_plans WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() === 1;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function bind(array $data): array
    {
        return [
            'member_id' => $data['member_id'],
            'name' => $data['name'],
            'goal' => $data['goal'],
            'daily_calories' => (int) $data['daily_calories'],
            'description' => $data['description'],
            'status' => $data['status'] ?? 'active',
        ];
    }
}
