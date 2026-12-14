<?php

/**
 * Modelo de Rutinas de ejercicio asignadas a un miembro
 * Se ejecuta en el SERVIDOR.
 */

require_once __DIR__ . '/BaseModel.php';

class Routine extends BaseModel
{
    public const LEVELS = ['beginner' => 'Principiante', 'intermediate' => 'Intermedio', 'advanced' => 'Avanzado'];
    public const GOALS = [
        'strength' => 'Fuerza',
        'hypertrophy' => 'Hipertrofia',
        'endurance' => 'Resistencia',
        'weight_loss' => 'Pérdida de peso',
        'mobility' => 'Movilidad'
    ];

    protected function table(): string
    {
        return 'routines';
    }

    public function columns(): array
    {
        return ['member_id', 'name', 'level', 'goal', 'days_per_week', 'start_date', 'notes'];
    }

    protected function listSql(): string
    {
        return 'SELECT r.*, m.name AS member_name,
                       (SELECT COUNT(*) FROM routine_exercises e WHERE e.routine_id = r.id) AS exercise_count
                FROM routines r
                JOIN members m ON m.id = r.member_id
                ORDER BY r.start_date DESC, r.id DESC';
    }

    /**
     * Rutina con el nombre del miembro (para la vista de detalle)
     *
     * @return array<string, mixed>|false
     */
    public function getWithMember(int $id)
    {
        $stmt = $this->db->prepare('SELECT r.*, m.name AS member_name FROM routines r
                                    JOIN members m ON m.id = r.member_id WHERE r.id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }
}
