<?php

/**
 * Modelo de asignaciones de rutinas a miembros (SERVIDOR)
 */

require_once __DIR__ . '/../config/database.php';

class Assignment
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getByRoutine($routineId)
    {
        $stmt = $this->db->prepare(
            'SELECT a.*, m.name AS member_name FROM routine_assignments a
             JOIN members m ON m.id = a.member_id
             WHERE a.routine_id = :id ORDER BY a.start_date DESC, m.name'
        );
        $stmt->execute(['id' => $routineId]);
        return $stmt->fetchAll();
    }

    public function getByMember($memberId)
    {
        $stmt = $this->db->prepare(
            'SELECT a.*, r.name AS routine_name FROM routine_assignments a
             JOIN routines r ON r.id = a.routine_id
             WHERE a.member_id = :id ORDER BY a.start_date DESC'
        );
        $stmt->execute(['id' => $memberId]);
        return $stmt->fetchAll();
    }

    public function activeMembers()
    {
        $stmt = $this->db->prepare("SELECT id, name FROM members WHERE status = 'active' ORDER BY name");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Asigna la rutina a todos los miembros o a ninguno.
     *
     * @param int[] $memberIds
     */
    public function assign($routineId, array $memberIds, $start, $end)
    {
        $exercises = $this->db->prepare('SELECT COUNT(*) FROM routine_exercises WHERE routine_id = :id');
        $exercises->execute(['id' => $routineId]);
        if ((int) $exercises->fetchColumn() === 0) {
            throw new DomainException('La rutina no tiene ejercicios');
        }

        $member = $this->db->prepare('SELECT name, status FROM members WHERE id = :id');
        $insert = $this->db->prepare(
            'INSERT INTO routine_assignments (routine_id, member_id, start_date, end_date)
             VALUES (:routine, :member, :start, :end)'
        );

        $this->db->beginTransaction();
        try {
            foreach ($memberIds as $id) {
                $member->execute(['id' => $id]);
                $row = $member->fetch();
                if (!$row || $row['status'] !== 'active') {
                    throw new DomainException('Solo se puede asignar a miembros activos');
                }
                try {
                    $insert->execute(['routine' => $routineId, 'member' => $id, 'start' => $start, 'end' => $end]);
                } catch (PDOException $e) {
                    if ($e->getCode() === '23P01') {
                        throw new DomainException($row['name'] . ' ya tiene una rutina en esas fechas');
                    }
                    throw $e;
                }
            }
            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** Quita una asignación; sus entrenamientos registrados se eliminan con ella */
    public function delete($routineId, $assignmentId)
    {
        $stmt = $this->db->prepare('DELETE FROM routine_assignments WHERE id = :id AND routine_id = :routine');
        $stmt->execute(['id' => $assignmentId, 'routine' => $routineId]);
    }
}
