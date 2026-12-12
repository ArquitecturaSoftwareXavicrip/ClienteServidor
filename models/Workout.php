<?php

/**
 * Modelo de entrenamientos registrados (SERVIDOR)
 */

require_once __DIR__ . '/../config/database.php';

class Workout
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Porcentaje de fechas planificadas que tienen registro (FR-005).
     *
     * @param int[]    $days  días planificados (1 = lunes)
     * @param string[] $dates fechas con registro, Y-m-d
     * @return int|null null si todavía no hubo ninguna fecha planificada
     */
    public static function adherence($start, $end, array $days, array $dates, $today)
    {
        $planned = 0;
        $done = 0;
        $logged = array_flip($dates);
        $last = min($end, $today);
        for ($date = new DateTime($start); $date->format('Y-m-d') <= $last; $date->modify('+1 day')) {
            if (in_array((int) $date->format('N'), $days, true)) {
                $planned++;
                $done += isset($logged[$date->format('Y-m-d')]) ? 1 : 0;
            }
        }
        return $planned ? (int) round($done * 100 / $planned) : null;
    }

    /** Asignación del miembro vigente en esa fecha */
    public function assignmentOn($memberId, $date)
    {
        $stmt = $this->db->prepare(
            'SELECT a.*, r.name AS routine_name FROM routine_assignments a
             JOIN routines r ON r.id = a.routine_id
             WHERE a.member_id = :member AND CAST(:date AS date) BETWEEN a.start_date AND a.end_date'
        );
        $stmt->execute(['member' => $memberId, 'date' => $date]);
        return $stmt->fetch();
    }

    /**
     * Guarda el entrenamiento de un día.
     *
     * @param array $entries [['exercise_id' => int, 'sets' => int, 'reps' => int, 'weight' => float], ...]
     */
    public function record($memberId, $date, array $entries, $today)
    {
        if ($date > $today) {
            throw new DomainException('No se puede registrar una fecha futura');
        }
        $assignment = $this->assignmentOn($memberId, $date);
        if (!$assignment) {
            throw new DomainException('El miembro no tiene una rutina asignada en esa fecha');
        }
        if (!$entries) {
            throw new DomainException('Anote al menos un ejercicio');
        }

        $allowed = $this->db->prepare(
            'SELECT 1 FROM routine_exercises WHERE routine_id = :routine AND exercise_id = :exercise'
        );
        $workout = $this->db->prepare(
            'INSERT INTO workouts (assignment_id, workout_date) VALUES (:assignment, :date) RETURNING id'
        );
        $set = $this->db->prepare(
            'INSERT INTO workout_sets (workout_id, exercise_id, sets, reps, weight)
             VALUES (:workout, :exercise_id, :sets, :reps, :weight)'
        );

        $this->db->beginTransaction();
        try {
            $workout->execute(['assignment' => $assignment['id'], 'date' => $date]);
            $id = (int) $workout->fetchColumn();
            foreach ($entries as $entry) {
                $allowed->execute(['routine' => $assignment['routine_id'], 'exercise' => $entry['exercise_id']]);
                if (!$allowed->fetchColumn()) {
                    throw new DomainException('El ejercicio no pertenece a la rutina');
                }
                $set->execute($entry + ['workout' => $id]);
            }
            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            if ($e instanceof PDOException && $e->getCode() === '23505') {
                throw new DomainException('Ya hay un entrenamiento registrado en esa fecha');
            }
            throw $e;
        }
    }

    /** Historial del miembro, del más reciente al más antiguo */
    public function history($memberId)
    {
        $stmt = $this->db->prepare(
            'SELECT w.id AS workout_id, w.workout_date, e.name, s.sets, s.reps, s.weight
             FROM workouts w
             JOIN routine_assignments a ON a.id = w.assignment_id
             JOIN workout_sets s ON s.workout_id = w.id
             JOIN exercises e ON e.id = s.exercise_id
             WHERE a.member_id = :member
             ORDER BY w.workout_date DESC, s.id'
        );
        $stmt->execute(['member' => $memberId]);
        return $stmt->fetchAll();
    }

    /** Mayor peso por ejercicio y la primera fecha en que se logró */
    public function records($memberId)
    {
        $stmt = $this->db->prepare(
            'SELECT DISTINCT ON (e.name) e.name, s.weight, w.workout_date
             FROM workout_sets s
             JOIN workouts w ON w.id = s.workout_id
             JOIN routine_assignments a ON a.id = w.assignment_id
             JOIN exercises e ON e.id = s.exercise_id
             WHERE a.member_id = :member
             ORDER BY e.name, s.weight DESC, w.workout_date'
        );
        $stmt->execute(['member' => $memberId]);
        return $stmt->fetchAll();
    }

    public function assignmentAdherence(array $assignment, $today)
    {
        $days = $this->db->prepare('SELECT DISTINCT day FROM routine_exercises WHERE routine_id = :id');
        $days->execute(['id' => $assignment['routine_id']]);
        $dates = $this->db->prepare('SELECT workout_date FROM workouts WHERE assignment_id = :id');
        $dates->execute(['id' => $assignment['id']]);

        return self::adherence(
            $assignment['start_date'],
            $assignment['end_date'],
            array_map('intval', $days->fetchAll(PDO::FETCH_COLUMN)),
            $dates->fetchAll(PDO::FETCH_COLUMN),
            $today
        );
    }

    public function delete($memberId, $workoutId)
    {
        $stmt = $this->db->prepare(
            'DELETE FROM workouts w USING routine_assignments a
             WHERE w.id = :id AND a.id = w.assignment_id AND a.member_id = :member'
        );
        $stmt->execute(['id' => $workoutId, 'member' => $memberId]);
    }
}
