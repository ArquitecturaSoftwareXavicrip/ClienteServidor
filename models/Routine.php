<?php

/**
 * Modelo de Rutina - SERVIDOR: acceso a datos de rutinas y sus ejercicios
 */

require_once __DIR__ . '/../config/database.php';

class Routine
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAll()
    {
        $stmt = $this->db->prepare(
            "SELECT r.*, m.name AS member_name, COUNT(e.id) AS exercise_count
             FROM routines r
             LEFT JOIN members m ON m.id = r.member_id
             LEFT JOIN routine_exercises e ON e.routine_id = r.id
             GROUP BY r.id, m.name
             ORDER BY r.created_at DESC, r.id DESC"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare(
            "SELECT r.*, m.name AS member_name
             FROM routines r LEFT JOIN members m ON m.id = r.member_id
             WHERE r.id = :id"
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function create($data)
    {
        $stmt = $this->db->prepare(
            "INSERT INTO routines (name, goal, level, member_id)
             VALUES (:name, :goal, :level, :member_id) RETURNING id"
        );
        $stmt->execute($data);
        return (int) $stmt->fetchColumn();
    }

    public function update($id, $data)
    {
        $stmt = $this->db->prepare(
            "UPDATE routines SET name = :name, goal = :goal, level = :level, member_id = :member_id
             WHERE id = :id"
        );
        return $stmt->execute($data + ['id' => $id]);
    }

    public function delete($id)
    {
        $stmt = $this->db->prepare("DELETE FROM routines WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    public function getExercises($routineId)
    {
        $stmt = $this->db->prepare("SELECT * FROM routine_exercises WHERE routine_id = :id ORDER BY id");
        $stmt->execute(['id' => $routineId]);
        return $stmt->fetchAll();
    }

    public function addExercise($routineId, $data)
    {
        $stmt = $this->db->prepare(
            "INSERT INTO routine_exercises (routine_id, name, sets, reps, rest_seconds)
             VALUES (:routine_id, :name, :sets, :reps, :rest_seconds)"
        );
        return $stmt->execute($data + ['routine_id' => $routineId]);
    }

    public function deleteExercise($routineId, $exerciseId)
    {
        $stmt = $this->db->prepare("DELETE FROM routine_exercises WHERE id = :id AND routine_id = :routine_id");
        return $stmt->execute(['id' => $exerciseId, 'routine_id' => $routineId]);
    }
}
