<?php

/**
 * Modelo de Ejercicios de una rutina (series, repeticiones, descanso)
 * Se ejecuta en el SERVIDOR.
 */

require_once __DIR__ . '/BaseModel.php';

class RoutineExercise extends BaseModel
{
    /** Máximo de ejercicios por rutina (regla de negocio, validada en el SERVIDOR) */
    public const MAX_PER_ROUTINE = 12;

    protected function table(): string
    {
        return 'routine_exercises';
    }

    public function columns(): array
    {
        return ['routine_id', 'exercise', 'sets', 'reps', 'rest_seconds'];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getByRoutine(int $routineId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM routine_exercises WHERE routine_id = :routine_id ORDER BY id');
        $stmt->execute([':routine_id' => $routineId]);
        return $stmt->fetchAll();
    }

    public function countByRoutine(int $routineId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM routine_exercises WHERE routine_id = :routine_id');
        $stmt->execute([':routine_id' => $routineId]);
        return (int) $stmt->fetchColumn();
    }

    /** Elimina un ejercicio solo si pertenece a la rutina indicada */
    public function deleteFromRoutine(int $id, int $routineId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM routine_exercises WHERE id = :id AND routine_id = :routine_id');
        $stmt->execute([':id' => $id, ':routine_id' => $routineId]);
        return $stmt->rowCount() > 0;
    }
}
