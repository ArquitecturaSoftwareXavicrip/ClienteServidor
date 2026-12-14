<?php

/**
 * Modelo de Comida de la Dieta
 *
 * Este modelo representa la capa de acceso a datos para las comidas de un
 * plan de dieta semanal (una comida por día de la semana y tipo de comida).
 * Se ejecuta en el SERVIDOR y se comunica con la base de datos.
 */

require_once __DIR__ . '/../config/database.php';

class DietMeal
{
    /**
     * Días válidos de la semana (clave en BD => etiqueta para la VISTA)
     * Deben coincidir con el CHECK de la tabla diet_meals
     */
    public const DAYS = [
        'monday' => 'Lunes',
        'tuesday' => 'Martes',
        'wednesday' => 'Miércoles',
        'thursday' => 'Jueves',
        'friday' => 'Viernes',
        'saturday' => 'Sábado',
        'sunday' => 'Domingo'
    ];

    /**
     * Tipos de comida válidos (clave en BD => etiqueta para la VISTA)
     * Deben coincidir con el CHECK de la tabla diet_meals
     */
    public const MEAL_TYPES = [
        'breakfast' => 'Desayuno',
        'mid_morning' => 'Media mañana',
        'lunch' => 'Almuerzo',
        'snack' => 'Merienda',
        'dinner' => 'Cena'
    ];

    /** @var PDO */
    private $db;

    public function __construct()
    {
        $database = Database::getInstance();
        $this->db = $database->getConnection();
    }

    /**
     * Obtiene las comidas de un plan desde el SERVIDOR de base de datos
     *
     * @param int $planId ID del plan de dieta
     * @return array Lista de comidas del plan
     */
    public function getByPlanId(int $planId): array
    {
        $sql = "SELECT * FROM diet_meals WHERE diet_plan_id = :plan_id ORDER BY id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['plan_id' => $planId]);
        return $stmt->fetchAll();
    }

    /**
     * Obtiene las comidas de un plan organizadas como grilla semanal
     *
     * @param int $planId ID del plan de dieta
     * @return array Grilla [día][tipo] => ['description' => ..., 'calories' => ...]
     */
    public function getGridByPlanId(int $planId): array
    {
        $grid = [];
        foreach ($this->getByPlanId($planId) as $meal) {
            $grid[$meal['day_of_week']][$meal['meal_type']] = [
                'description' => $meal['description'],
                'calories' => (int) $meal['calories']
            ];
        }
        return $grid;
    }

    /**
     * Reemplaza todas las comidas de un plan en el SERVIDOR
     * Debe llamarse dentro de una transacción (ver DietPlan)
     *
     * @param int $planId ID del plan de dieta
     * @param array $meals Grilla [día][tipo] => ['description' => string, 'calories' => int]
     * @return void
     */
    public function replaceForPlan(int $planId, array $meals): void
    {
        $delete = $this->db->prepare("DELETE FROM diet_meals WHERE diet_plan_id = :plan_id");
        $delete->execute(['plan_id' => $planId]);

        $sql = "INSERT INTO diet_meals (diet_plan_id, day_of_week, meal_type, description, calories)
                VALUES (:plan_id, :day_of_week, :meal_type, :description, :calories)";
        $insert = $this->db->prepare($sql);

        foreach ($meals as $day => $types) {
            foreach ($types as $type => $meal) {
                $insert->execute([
                    'plan_id' => $planId,
                    'day_of_week' => $day,
                    'meal_type' => $type,
                    'description' => $meal['description'],
                    'calories' => $meal['calories']
                ]);
            }
        }
    }
}
