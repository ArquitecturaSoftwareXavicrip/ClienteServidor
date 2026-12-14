<?php

/**
 * Modelo de Dieta (SERVIDOR): dietas con su plan semanal de comidas
 * y su asignación a miembros (sin fechas cruzadas por miembro).
 */

require_once __DIR__ . '/../config/database.php';

class Diet
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAll()
    {
        $stmt = $this->db->prepare(
            'SELECT d.*,
                    (SELECT COUNT(*) FROM diet_meals m WHERE m.diet_id = d.id) AS meal_count,
                    (SELECT COUNT(*) FROM diet_assignments a
                     WHERE a.diet_id = d.id AND CURRENT_DATE BETWEEN a.start_date AND a.end_date) AS member_count
             FROM diets d ORDER BY d.created_at DESC, d.id DESC'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare('SELECT * FROM diets WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function create(array $data)
    {
        $stmt = $this->db->prepare(
            'INSERT INTO diets (name, goal, daily_calories) VALUES (:name, :goal, :daily_calories) RETURNING id'
        );
        $stmt->execute($data);
        return (int) $stmt->fetchColumn();
    }

    public function update($id, array $data)
    {
        $stmt = $this->db->prepare(
            'UPDATE diets SET name = :name, goal = :goal, daily_calories = :daily_calories WHERE id = :id'
        );
        $stmt->execute($data + ['id' => $id]);
    }

    public function delete($id)
    {
        $stmt = $this->db->prepare('DELETE FROM diets WHERE id = :id');
        try {
            $stmt->execute(['id' => $id]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23503') {
                throw new DomainException('No se puede eliminar: la dieta está asignada a miembros');
            }
            throw $e;
        }
    }

    /** Plan semanal: [día => [comida => fila]] */
    public function getPlan($dietId)
    {
        $stmt = $this->db->prepare('SELECT * FROM diet_meals WHERE diet_id = :id ORDER BY day');
        $stmt->execute(['id' => $dietId]);
        $plan = [];
        foreach ($stmt->fetchAll() as $row) {
            $plan[(int) $row['day']][$row['meal']] = $row;
        }
        return $plan;
    }

    /** Guarda la comida de un día; si ya existía, la reemplaza */
    public function setMeal($dietId, $day, $meal, $description, $calories)
    {
        $stmt = $this->db->prepare(
            'INSERT INTO diet_meals (diet_id, day, meal, description, calories)
             VALUES (:diet, :day, :meal, :description, :calories)
             ON CONFLICT (diet_id, day, meal)
             DO UPDATE SET description = EXCLUDED.description, calories = EXCLUDED.calories'
        );
        $stmt->execute([
            'diet' => $dietId, 'day' => $day, 'meal' => $meal,
            'description' => $description, 'calories' => $calories,
        ]);
    }

    public function removeMeal($dietId, $mealId)
    {
        $stmt = $this->db->prepare('DELETE FROM diet_meals WHERE id = :id AND diet_id = :diet');
        $stmt->execute(['id' => $mealId, 'diet' => $dietId]);
    }

    /** Copia todas las comidas de un día a otro (reemplaza las del destino) */
    public function copyDay($dietId, $from, $to)
    {
        $this->db->beginTransaction();
        try {
            $delete = $this->db->prepare('DELETE FROM diet_meals WHERE diet_id = :diet AND day = :to');
            $delete->execute(['diet' => $dietId, 'to' => $to]);
            $copy = $this->db->prepare(
                'INSERT INTO diet_meals (diet_id, day, meal, description, calories)
                 SELECT diet_id, :to, meal, description, calories FROM diet_meals WHERE diet_id = :diet AND day = :from'
            );
            $copy->execute(['diet' => $dietId, 'from' => $from, 'to' => $to]);
            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getAssignments($dietId)
    {
        $stmt = $this->db->prepare(
            'SELECT a.*, m.name AS member_name, CURRENT_DATE BETWEEN a.start_date AND a.end_date AS is_current
             FROM diet_assignments a JOIN members m ON m.id = a.member_id
             WHERE a.diet_id = :diet ORDER BY a.start_date DESC'
        );
        $stmt->execute(['diet' => $dietId]);
        return $stmt->fetchAll();
    }

    public function assign($dietId, $memberId, $start, $end)
    {
        $stmt = $this->db->prepare(
            "INSERT INTO diet_assignments (diet_id, member_id, start_date, end_date)
             SELECT :diet, m.id, :start, :end FROM members m WHERE m.id = :member AND m.status = 'active'"
        );
        try {
            $stmt->execute(['diet' => $dietId, 'member' => $memberId, 'start' => $start, 'end' => $end]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23P01') {
                throw new DomainException('El miembro ya tiene una dieta asignada en esas fechas');
            }
            throw $e;
        }
        if ($stmt->rowCount() === 0) {
            throw new DomainException('El miembro no existe o no está activo');
        }
    }

    public function unassign($dietId, $assignmentId)
    {
        $stmt = $this->db->prepare('DELETE FROM diet_assignments WHERE id = :id AND diet_id = :diet');
        $stmt->execute(['id' => $assignmentId, 'diet' => $dietId]);
    }
}
