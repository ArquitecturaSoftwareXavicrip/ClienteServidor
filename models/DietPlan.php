<?php

/**
 * Modelo de Plan de Dieta Semanal
 *
 * Este modelo representa la capa de acceso a datos para los planes de
 * alimentación semanales asignados a los miembros.
 * Se ejecuta en el SERVIDOR y se comunica con la base de datos.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/DietMeal.php';

class DietPlan
{
    /**
     * Objetivos válidos (clave en BD => etiqueta para la VISTA)
     * Deben coincidir con el CHECK de la tabla diet_plans
     */
    public const GOALS = [
        'lose_weight' => 'Bajar de peso',
        'gain_muscle' => 'Ganar masa muscular',
        'maintenance' => 'Mantenimiento'
    ];

    /** @var PDO */
    private $db;

    /** @var DietMeal */
    private $mealModel;

    public function __construct()
    {
        $database = Database::getInstance();
        $this->db = $database->getConnection();
        $this->mealModel = new DietMeal();
    }

    /**
     * Obtiene todos los planes desde el SERVIDOR de base de datos
     *
     * @return array Lista de planes con el miembro y un resumen de comidas
     */
    public function getAll(): array
    {
        $sql = "SELECT dp.*, m.name AS member_name, m.email AS member_email,
                       COUNT(dm.id) AS meal_count
                FROM diet_plans dp
                INNER JOIN members m ON dp.member_id = m.id
                LEFT JOIN diet_meals dm ON dm.diet_plan_id = dp.id
                GROUP BY dp.id, m.name, m.email
                ORDER BY dp.week_start_date DESC, dp.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Obtiene un plan por ID desde el SERVIDOR
     *
     * @param int $id ID del plan
     * @return array|false Datos del plan o false si no existe
     */
    public function getById(int $id)
    {
        $sql = "SELECT dp.*, m.name AS member_name, m.email AS member_email
                FROM diet_plans dp
                INNER JOIN members m ON dp.member_id = m.id
                WHERE dp.id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Crea un plan y sus comidas en el SERVIDOR (en una sola transacción)
     *
     * @param array $data Datos del plan ya validados
     * @param array $meals Grilla de comidas ya validada
     * @return int ID del plan creado
     */
    public function create(array $data, array $meals): int
    {
        $this->db->beginTransaction();
        try {
            $sql = "INSERT INTO diet_plans (member_id, name, goal, week_start_date, daily_calories, notes)
                    VALUES (:member_id, :name, :goal, :week_start_date, :daily_calories, :notes)
                    RETURNING id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($this->planParams($data));
            $id = (int) $stmt->fetchColumn();

            $this->mealModel->replaceForPlan($id, $meals);
            $this->db->commit();
            return $id;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Actualiza un plan y reemplaza sus comidas en el SERVIDOR (transacción)
     *
     * @param int $id ID del plan
     * @param array $data Datos del plan ya validados
     * @param array $meals Grilla de comidas ya validada
     * @return bool True si se actualizó correctamente
     */
    public function update(int $id, array $data, array $meals): bool
    {
        $this->db->beginTransaction();
        try {
            $sql = "UPDATE diet_plans
                    SET member_id = :member_id, name = :name, goal = :goal,
                        week_start_date = :week_start_date, daily_calories = :daily_calories,
                        notes = :notes
                    WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $params = $this->planParams($data);
            $params['id'] = $id;
            $stmt->execute($params);

            $this->mealModel->replaceForPlan($id, $meals);
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Elimina un plan del SERVIDOR (sus comidas se borran por ON DELETE CASCADE)
     *
     * @param int $id ID del plan
     * @return bool True si se eliminó algún registro
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM diet_plans WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Verifica si el miembro ya tiene un plan para esa semana en el SERVIDOR
     *
     * @param int $memberId ID del miembro
     * @param string $weekStart Fecha de inicio de semana (Y-m-d)
     * @param int|null $excludeId ID a excluir de la verificación (para edición)
     * @return bool True si ya existe un plan
     */
    public function existsForMemberWeek(int $memberId, string $weekStart, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM diet_plans
                WHERE member_id = :member_id AND week_start_date = :week_start";
        $params = ['member_id' => $memberId, 'week_start' => $weekStart];

        if ($excludeId !== null) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Construye los parámetros nombrados del plan para los prepared statements
     *
     * @param array $data Datos del plan
     * @return array Parámetros nombrados
     */
    private function planParams(array $data): array
    {
        return [
            'member_id' => $data['member_id'],
            'name' => $data['name'],
            'goal' => $data['goal'],
            'week_start_date' => $data['week_start_date'],
            'daily_calories' => $data['daily_calories'],
            'notes' => $data['notes'] !== '' ? $data['notes'] : null
        ];
    }
}
