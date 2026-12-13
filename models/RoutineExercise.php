<?php
/**
 * Modelo de Ejercicio de Rutina
 *
 * Este modelo representa la capa de acceso a datos para los ejercicios pertenecientes
 * a una rutina de entrenamiento. Se ejecuta en el SERVIDOR mediante prepared statements PDO.
 */

require_once __DIR__ . '/../config/database.php';

class RoutineExercise
{
    /** @var array<int, string> */
    public const MUSCLE_GROUPS = [
        'Pecho',
        'Espalda',
        'Piernas',
        'Hombros',
        'Brazos',
        'Core',
        'Cardio',
        'Cuerpo completo',
    ];

    private PDO $db;

    public function __construct()
    {
        $database = Database::getInstance();
        $this->db = $database->getConnection();
    }

    /**
     * Obtiene todos los ejercicios de una rutina ordenados por secuencia de ejecución.
     *
     * @param int $routineId ID de la rutina padre
     * @return array<int, array<string, mixed>> Lista ordenada de ejercicios
     */
    public function getByRoutineId(int $routineId): array
    {
        $sql = "SELECT *
                FROM routine_exercises
                WHERE routine_id = :routine_id
                ORDER BY exercise_order ASC, id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['routine_id' => $routineId]);

        return $stmt->fetchAll();
    }

    /**
     * Obtiene un ejercicio por su ID desde el SERVIDOR.
     *
     * @param int $id ID del ejercicio
     * @return array<string, mixed>|false Datos del ejercicio o false si no existe
     */
    public function getById(int $id)
    {
        $stmt = $this->db->prepare('SELECT * FROM routine_exercises WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Calcula el siguiente orden de ejecución sugerido para una rutina.
     *
     * @param int $routineId ID de la rutina padre
     * @return int Siguiente número de orden (>= 1)
     */
    public function getNextOrder(int $routineId): int
    {
        $sql = 'SELECT COALESCE(MAX(exercise_order), 0) + 1 FROM routine_exercises WHERE routine_id = :routine_id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['routine_id' => $routineId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Registra un nuevo ejercicio dentro de una rutina en el SERVIDOR.
     *
     * @param array<string, mixed> $data Datos validados del ejercicio
     * @return int ID del ejercicio creado
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO routine_exercises (
                    routine_id, name, muscle_group, sets, reps, rest_seconds, exercise_order, notes
                ) VALUES (
                    :routine_id, :name, :muscle_group, :sets, :reps, :rest_seconds, :exercise_order, :notes
                )";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'routine_id' => (int) $data['routine_id'],
            'name' => $data['name'],
            'muscle_group' => $data['muscle_group'],
            'sets' => (int) $data['sets'],
            'reps' => $data['reps'],
            'rest_seconds' => $data['rest_seconds'],
            'exercise_order' => (int) $data['exercise_order'],
            'notes' => $data['notes'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza un ejercicio existente en el SERVIDOR.
     *
     * @param int $id ID del ejercicio
     * @param array<string, mixed> $data Datos validados actualizados
     * @return bool True si se actualizó correctamente
     */
    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE routine_exercises
                SET name = :name,
                    muscle_group = :muscle_group,
                    sets = :sets,
                    reps = :reps,
                    rest_seconds = :rest_seconds,
                    exercise_order = :exercise_order,
                    notes = :notes
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'name' => $data['name'],
            'muscle_group' => $data['muscle_group'],
            'sets' => (int) $data['sets'],
            'reps' => $data['reps'],
            'rest_seconds' => $data['rest_seconds'],
            'exercise_order' => (int) $data['exercise_order'],
            'notes' => $data['notes'],
        ]);
    }

    /**
     * Elimina un ejercicio individual del SERVIDOR.
     *
     * @param int $id ID del ejercicio
     * @return bool True si se eliminó correctamente
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM routine_exercises WHERE id = :id');

        return $stmt->execute(['id' => $id]);
    }
}
