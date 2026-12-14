<?php

/**
 * Modelo de Rutina (SERVIDOR): rutinas y su plan semanal
 */

require_once __DIR__ . '/../config/database.php';

class Routine
{
    public const DAYS = [1 => 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAll()
    {
        $stmt = $this->db->prepare(
            'SELECT r.*, COUNT(p.id) AS exercise_count, COUNT(DISTINCT p.day) AS day_count
             FROM routines r LEFT JOIN routine_exercises p ON p.routine_id = r.id
             GROUP BY r.id ORDER BY r.created_at DESC, r.id DESC'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare('SELECT * FROM routines WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function create($data)
    {
        $stmt = $this->db->prepare(
            'INSERT INTO routines (name, goal, level) VALUES (:name, :goal, :level) RETURNING id'
        );
        $stmt->execute($data);
        return (int) $stmt->fetchColumn();
    }

    public function update($id, $data)
    {
        $stmt = $this->db->prepare('UPDATE routines SET name = :name, goal = :goal, level = :level WHERE id = :id');
        $stmt->execute($data + ['id' => $id]);
    }

    public function delete($id)
    {
        $stmt = $this->db->prepare('DELETE FROM routines WHERE id = :id');
        try {
            $stmt->execute(['id' => $id]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23503') {
                throw new DomainException('No se puede eliminar: la rutina está asignada a miembros');
            }
            throw $e;
        }
    }

    /** Plan agrupado por día: [1 => [fila, ...], 4 => [...]] */
    public function getPlan($routineId)
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, e.name, e.image_1
             FROM routine_exercises p JOIN exercises e ON e.id = p.exercise_id
             WHERE p.routine_id = :id ORDER BY p.day, p.position'
        );
        $stmt->execute(['id' => $routineId]);

        $plan = [];
        foreach ($stmt->fetchAll() as $row) {
            $plan[(int) $row['day']][] = $row;
        }
        return $plan;
    }

    public function addExercise($routineId, $exerciseId, $day, $sets, $reps, $rest)
    {
        $stmt = $this->db->prepare(
            'INSERT INTO routine_exercises (routine_id, exercise_id, day, position, sets, reps, rest_seconds)
             SELECT :routine, :exercise, :day, COALESCE(MAX(position), 0) + 1, :sets, :reps, :rest
             FROM routine_exercises WHERE routine_id = :same_routine AND day = :same_day'
        );
        try {
            $stmt->execute([
                'routine' => $routineId, 'exercise' => $exerciseId, 'day' => $day,
                'sets' => $sets, 'reps' => $reps, 'rest' => $rest,
                'same_routine' => $routineId, 'same_day' => $day,
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23505') {
                throw new DomainException('Ese ejercicio ya está en ese día');
            }
            if ($e->getCode() === '23503') {
                throw new DomainException('El ejercicio no existe');
            }
            throw $e;
        }
    }

    /** Intercambia el ejercicio con el anterior del mismo día */
    public function moveUp($routineId, $rowId)
    {
        $stmt = $this->db->prepare(
            'WITH actual AS (
                 SELECT id, day, position FROM routine_exercises WHERE id = :id AND routine_id = :routine
             ), anterior AS (
                 SELECT p.id, p.position FROM routine_exercises p, actual a
                 WHERE p.routine_id = :same_routine AND p.day = a.day AND p.position < a.position
                 ORDER BY p.position DESC LIMIT 1
             )
             UPDATE routine_exercises SET position = CASE
                 WHEN routine_exercises.id = actual.id THEN anterior.position ELSE actual.position END
             FROM actual, anterior
             WHERE routine_exercises.id IN (actual.id, anterior.id)'
        );
        $stmt->execute(['id' => $rowId, 'routine' => $routineId, 'same_routine' => $routineId]);
    }

    public function removeExercise($routineId, $rowId)
    {
        $stmt = $this->db->prepare('DELETE FROM routine_exercises WHERE id = :id AND routine_id = :routine');
        $stmt->execute(['id' => $rowId, 'routine' => $routineId]);
    }
}
