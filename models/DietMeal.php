<?php
/**
 * Modelo de Comida de un Plan de Alimentación
 *
 * Capa de acceso a datos para las comidas de la dieta semanal.
 * Se ejecuta en el SERVIDOR y se comunica con PostgreSQL mediante prepared statements PDO.
 */

require_once __DIR__ . '/../config/database.php';

class DietMeal
{
    /** @var array<int, string> Orden de visualización: Lunes a Domingo */
    public const DAYS = [
        'Lunes',
        'Martes',
        'Miércoles',
        'Jueves',
        'Viernes',
        'Sábado',
        'Domingo',
    ];

    /** @var array<int, string> Orden de visualización: de la mañana a la noche */
    public const MEAL_TYPES = [
        'Desayuno',
        'Media mañana',
        'Almuerzo',
        'Merienda',
        'Cena',
    ];

    public const MAX_CALORIES = 5000;

    /** SQLSTATE de violación de unicidad en PostgreSQL. */
    private const UNIQUE_VIOLATION = '23505';

    private PDO $db;

    public function __construct()
    {
        $database = Database::getInstance();
        $this->db = $database->getConnection();
    }

    /**
     * Comidas de un plan (una sola consulta; el agrupado por día y tipo lo hace el controlador).
     *
     * @param int $planId
     * @return array<int, array<string, mixed>>
     */
    public function getByPlanId(int $planId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM diet_meals WHERE plan_id = :plan_id ORDER BY id ASC');
        $stmt->execute(['plan_id' => $planId]);

        return $stmt->fetchAll();
    }

    /**
     * @param int $id
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $stmt = $this->db->prepare('SELECT * FROM diet_meals WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Indica si ya existe una comida en ese plan, día y tipo.
     *
     * @param int $planId
     * @param string $day
     * @param string $type
     * @param int|null $excludeId Comida a excluir (edición)
     * @return bool
     */
    public function slotExists(int $planId, string $day, string $type, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM diet_meals WHERE plan_id = :plan_id AND day_of_week = :day AND meal_type = :type';
        $params = ['plan_id' => $planId, 'day' => $day, 'type' => $type];

        if ($excludeId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Crea una comida. Devuelve 0 si el momento ya está cubierto (condición de carrera).
     *
     * @param array<string, mixed> $data Datos validados (incluye plan_id)
     * @return int
     */
    public function create(array $data): int
    {
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO diet_meals (plan_id, day_of_week, meal_type, description, calories, notes)
                 VALUES (:plan_id, :day_of_week, :meal_type, :description, :calories, :notes)"
            );
            $stmt->execute([
                'plan_id' => (int) $data['plan_id'],
                'day_of_week' => $data['day_of_week'],
                'meal_type' => $data['meal_type'],
                'description' => $data['description'],
                'calories' => $data['calories'],
                'notes' => $data['notes'],
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === self::UNIQUE_VIOLATION) {
                return 0;
            }
            throw $e;
        }

        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza una comida. Devuelve false si el nuevo momento ya está cubierto.
     *
     * @param int $id
     * @param array<string, mixed> $data Datos validados
     * @return bool
     */
    public function update(int $id, array $data): bool
    {
        try {
            $stmt = $this->db->prepare(
                "UPDATE diet_meals
                 SET day_of_week = :day_of_week,
                     meal_type = :meal_type,
                     description = :description,
                     calories = :calories,
                     notes = :notes
                 WHERE id = :id"
            );
            $stmt->execute([
                'id' => $id,
                'day_of_week' => $data['day_of_week'],
                'meal_type' => $data['meal_type'],
                'description' => $data['description'],
                'calories' => $data['calories'],
                'notes' => $data['notes'],
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === self::UNIQUE_VIOLATION) {
                return false;
            }
            throw $e;
        }

        return $stmt->rowCount() === 1;
    }

    /**
     * @param int $id
     * @return bool True si se eliminó una fila
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM diet_meals WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() === 1;
    }
}
