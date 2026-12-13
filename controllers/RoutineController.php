<?php
/**
 * Controlador de Rutinas de Ejercicios
 *
 * Maneja las peticiones HTTP del CLIENTE para gestionar rutinas y sus ejercicios,
 * coordinando en el SERVIDOR la validación de datos y la persistencia vía modelos PDO.
 */

require_once __DIR__ . '/../models/Routine.php';
require_once __DIR__ . '/../models/RoutineExercise.php';
require_once __DIR__ . '/../models/Member.php';

class RoutineController
{
    private Routine $routineModel;
    private RoutineExercise $exerciseModel;
    private Member $memberModel;

    public function __construct()
    {
        $this->routineModel = new Routine();
        $this->exerciseModel = new RoutineExercise();
        $this->memberModel = new Member();
    }

    /**
     * Lista las rutinas de ejercicios aplicando filtros GET opcionales.
     *
     * @return void
     */
    public function index(): void
    {
        // SERVIDOR: Normaliza y valida filtros recibidos desde el CLIENTE
        $filters = $this->extractFilters($_GET);
        $hasActiveFilters = (
            $filters['difficulty'] !== ''
            || $filters['status'] !== ''
            || $filters['member_id'] !== ''
        );

        $routines = $this->routineModel->getAll($filters);
        $members = $this->memberModel->getAll();

        // SERVIDOR: Renderiza la vista HTML para el CLIENTE
        require_once __DIR__ . '/../views/routines/index.php';
    }

    /**
     * Muestra el formulario para registrar una nueva rutina.
     *
     * @return void
     */
    public function create(): void
    {
        $members = $this->memberModel->getAll();
        $errors = [];
        $routine = [
            'name' => '',
            'goal' => '',
            'difficulty' => '',
            'duration_minutes' => '',
            'frequency' => '',
            'member_id' => '',
            'description' => '',
            'status' => 'active',
        ];

        require_once __DIR__ . '/../views/routines/create.php';
    }

    /**
     * Procesa la petición POST del CLIENTE para crear una nueva rutina.
     *
     * @return void
     */
    public function store(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('/index.php?controller=routine&action=index');
        }

        // SERVIDOR: Extrae y valida datos enviados por el CLIENTE
        $routine = $this->extractRoutineInput($_POST);
        $errors = $this->validateRoutine($routine);

        if (empty($errors)) {
            $this->routineModel->create($this->normalizeRoutinePayload($routine));
            $this->redirect('/index.php?controller=routine&action=index&success=created');
        }

        $members = $this->memberModel->getAll();
        require_once __DIR__ . '/../views/routines/create.php';
    }

    /**
     * Muestra el detalle de una rutina junto con su lista ordenada de ejercicios.
     *
     * @return void
     */
    public function show(): void
    {
        $id = $this->parsePositiveInt($_GET['id'] ?? null);
        if ($id === null) {
            $this->redirect('/index.php?controller=routine&action=index&error=not_found');
        }

        $routine = $this->routineModel->getById($id);
        if ($routine === false) {
            $this->redirect('/index.php?controller=routine&action=index&error=not_found');
        }

        $exercises = $this->exerciseModel->getByRoutineId($id);

        require_once __DIR__ . '/../views/routines/show.php';
    }

    /**
     * Muestra el formulario para editar una rutina existente.
     *
     * @return void
     */
    public function edit(): void
    {
        $id = $this->parsePositiveInt($_GET['id'] ?? null);
        if ($id === null) {
            $this->redirect('/index.php?controller=routine&action=index&error=not_found');
        }

        $routine = $this->routineModel->getById($id);
        if ($routine === false) {
            $this->redirect('/index.php?controller=routine&action=index&error=not_found');
        }

        $members = $this->memberModel->getAll();
        $errors = [];

        require_once __DIR__ . '/../views/routines/edit.php';
    }

    /**
     * Procesa la petición POST del CLIENTE para actualizar una rutina existente.
     *
     * @return void
     */
    public function update(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('/index.php?controller=routine&action=index');
        }

        $id = $this->parsePositiveInt($_POST['id'] ?? null);
        if ($id === null) {
            $this->redirect('/index.php?controller=routine&action=index&error=not_found');
        }

        $existing = $this->routineModel->getById($id);
        if ($existing === false) {
            $this->redirect('/index.php?controller=routine&action=index&error=not_found');
        }

        // SERVIDOR: Valida entradas y preserva los datos digitados ante errores
        $input = $this->extractRoutineInput($_POST);
        $errors = $this->validateRoutine($input);

        if (empty($errors)) {
            $this->routineModel->update($id, $this->normalizeRoutinePayload($input));
            $this->redirect('/index.php?controller=routine&action=index&success=updated');
        }

        $routine = array_merge($existing, $input, ['id' => $existing['id']]);
        $members = $this->memberModel->getAll();

        require_once __DIR__ . '/../views/routines/edit.php';
    }

    /**
     * Elimina una rutina existente (y sus ejercicios por cascada en PostgreSQL).
     *
     * @return void
     */
    public function delete(): void
    {
        $id = $this->parsePositiveInt($_GET['id'] ?? null);
        if ($id === null) {
            $this->redirect('/index.php?controller=routine&action=index&error=not_found');
        }

        $existing = $this->routineModel->getById($id);
        if ($existing === false) {
            $this->redirect('/index.php?controller=routine&action=index&error=not_found');
        }

        if ($this->routineModel->delete($id)) {
            $this->redirect('/index.php?controller=routine&action=index&success=deleted');
        }

        $this->redirect('/index.php?controller=routine&action=index&error=delete_failed');
    }

    /**
     * Muestra el formulario para agregar un ejercicio a una rutina existente.
     *
     * @return void
     */
    public function createExercise(): void
    {
        $routineId = $this->parsePositiveInt($_GET['routine_id'] ?? null);
        if ($routineId === null) {
            $this->redirect('/index.php?controller=routine&action=index&error=not_found');
        }

        $routine = $this->routineModel->getById($routineId);
        if ($routine === false) {
            $this->redirect('/index.php?controller=routine&action=index&error=not_found');
        }

        $errors = [];
        $exercise = [
            'routine_id' => $routineId,
            'name' => '',
            'muscle_group' => '',
            'sets' => '',
            'reps' => '',
            'rest_seconds' => '',
            'exercise_order' => (string) $this->exerciseModel->getNextOrder($routineId),
            'notes' => '',
        ];

        require_once __DIR__ . '/../views/routines/exercise_create.php';
    }

    /**
     * Procesa la petición POST del CLIENTE para agregar un ejercicio a una rutina.
     *
     * @return void
     */
    public function storeExercise(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('/index.php?controller=routine&action=index');
        }

        $routineId = $this->parsePositiveInt($_POST['routine_id'] ?? null);
        if ($routineId === null) {
            $this->redirect('/index.php?controller=routine&action=index&error=not_found');
        }

        $routine = $this->routineModel->getById($routineId);
        if ($routine === false) {
            $this->redirect('/index.php?controller=routine&action=index&error=not_found');
        }

        // SERVIDOR: Valida los datos del ejercicio antes de guardar
        $exercise = $this->extractExerciseInput($_POST, $routineId);
        $errors = $this->validateExercise($exercise);

        if (empty($errors)) {
            $this->exerciseModel->create($this->normalizeExercisePayload($exercise, $routineId));
            $this->redirect('/index.php?controller=routine&action=show&id=' . $routineId . '&success=created');
        }

        require_once __DIR__ . '/../views/routines/exercise_create.php';
    }

    /**
     * Muestra el formulario para editar un ejercicio existente dentro de una rutina.
     *
     * @return void
     */
    public function editExercise(): void
    {
        $id = $this->parsePositiveInt($_GET['id'] ?? null);
        if ($id === null) {
            $this->redirect('/index.php?controller=routine&action=index&error=not_found');
        }

        $exercise = $this->exerciseModel->getById($id);
        if ($exercise === false) {
            $this->redirect('/index.php?controller=routine&action=index&error=not_found');
        }

        $routine = $this->routineModel->getById((int) $exercise['routine_id']);
        if ($routine === false) {
            $this->redirect('/index.php?controller=routine&action=index&error=not_found');
        }

        $errors = [];

        require_once __DIR__ . '/../views/routines/exercise_edit.php';
    }

    /**
     * Procesa la petición POST del CLIENTE para actualizar un ejercicio existente.
     *
     * @return void
     */
    public function updateExercise(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('/index.php?controller=routine&action=index');
        }

        $id = $this->parsePositiveInt($_POST['id'] ?? null);
        if ($id === null) {
            $this->redirect('/index.php?controller=routine&action=index&error=not_found');
        }

        $existing = $this->exerciseModel->getById($id);
        if ($existing === false) {
            $this->redirect('/index.php?controller=routine&action=index&error=not_found');
        }

        $routineId = (int) $existing['routine_id'];
        $routine = $this->routineModel->getById($routineId);
        if ($routine === false) {
            $this->redirect('/index.php?controller=routine&action=index&error=not_found');
        }

        // SERVIDOR: Valida y preserva entradas ante errores
        $input = $this->extractExerciseInput($_POST, $routineId);
        $errors = $this->validateExercise($input);

        if (empty($errors)) {
            $this->exerciseModel->update($id, $this->normalizeExercisePayload($input, $routineId));
            $this->redirect('/index.php?controller=routine&action=show&id=' . $routineId . '&success=updated');
        }

        $exercise = array_merge($existing, $input, [
            'id' => $existing['id'],
            'routine_id' => $routineId,
        ]);

        require_once __DIR__ . '/../views/routines/exercise_edit.php';
    }

    /**
     * Elimina un ejercicio individual manteniendo intacta su rutina padre.
     *
     * @return void
     */
    public function deleteExercise(): void
    {
        $id = $this->parsePositiveInt($_GET['id'] ?? null);
        if ($id === null) {
            $this->redirect('/index.php?controller=routine&action=index&error=not_found');
        }

        $existing = $this->exerciseModel->getById($id);
        if ($existing === false) {
            $this->redirect('/index.php?controller=routine&action=index&error=not_found');
        }

        $routineId = (int) $existing['routine_id'];

        if ($this->exerciseModel->delete($id)) {
            $this->redirect('/index.php?controller=routine&action=show&id=' . $routineId . '&success=deleted');
        }

        $this->redirect('/index.php?controller=routine&action=show&id=' . $routineId . '&error=delete_failed');
    }

    /**
     * SERVIDOR: Normaliza y filtra criterios GET permitidos para el listado.
     *
     * @param array<string, mixed> $query
     * @return array<string, string>
     */
    private function extractFilters(array $query): array
    {
        $difficulty = trim((string) ($query['difficulty'] ?? ''));
        if (!in_array($difficulty, Routine::DIFFICULTIES, true)) {
            $difficulty = '';
        }

        $status = trim((string) ($query['status'] ?? ''));
        if (!array_key_exists($status, Routine::STATUSES)) {
            $status = '';
        }

        $rawMember = trim((string) ($query['member_id'] ?? ''));
        $memberId = '';
        if ($rawMember === 'general') {
            $memberId = 'general';
        } elseif ($this->parsePositiveInt($rawMember) !== null) {
            $memberId = (string) $this->parsePositiveInt($rawMember);
        }

        return [
            'difficulty' => $difficulty,
            'status' => $status,
            'member_id' => $memberId,
        ];
    }

    /**
     * @param array<string, mixed> $source
     * @return array<string, string>
     */
    private function extractRoutineInput(array $source): array
    {
        return [
            'name' => trim((string) ($source['name'] ?? '')),
            'goal' => trim((string) ($source['goal'] ?? '')),
            'difficulty' => trim((string) ($source['difficulty'] ?? '')),
            'duration_minutes' => trim((string) ($source['duration_minutes'] ?? '')),
            'frequency' => trim((string) ($source['frequency'] ?? '')),
            'member_id' => trim((string) ($source['member_id'] ?? '')),
            'description' => trim((string) ($source['description'] ?? '')),
            'status' => trim((string) ($source['status'] ?? 'active')),
        ];
    }

    /**
     * SERVIDOR: Valida los campos de una rutina según data-model.md.
     *
     * @param array<string, string> $data
     * @return array<string, string>
     */
    private function validateRoutine(array $data): array
    {
        $errors = [];

        if ($data['name'] === '') {
            $errors['name'] = 'El nombre de la rutina es requerido';
        } elseif ($this->stringLength($data['name']) > 100) {
            $errors['name'] = 'El nombre no puede superar 100 caracteres';
        }

        if (!in_array($data['goal'], Routine::GOALS, true)) {
            $errors['goal'] = 'Debe seleccionar un objetivo válido';
        }

        if (!in_array($data['difficulty'], Routine::DIFFICULTIES, true)) {
            $errors['difficulty'] = 'Debe seleccionar un nivel de dificultad válido';
        }

        $duration = filter_var($data['duration_minutes'], FILTER_VALIDATE_INT);
        if ($duration === false || $duration < 1 || $duration > 300) {
            $errors['duration_minutes'] = 'La duración estimada debe ser un número entero entre 1 y 300 minutos';
        }

        if ($data['frequency'] === '') {
            $errors['frequency'] = 'La frecuencia semanal es requerida';
        } elseif ($this->stringLength($data['frequency']) > 100) {
            $errors['frequency'] = 'La frecuencia no puede superar 100 caracteres';
        }

        if ($data['member_id'] !== '') {
            $memberId = $this->parsePositiveInt($data['member_id']);
            if ($memberId === null || $this->memberModel->getById($memberId) === false) {
                $errors['member_id'] = 'El miembro seleccionado no es válido';
            }
        }

        if (!array_key_exists($data['status'], Routine::STATUSES)) {
            $errors['status'] = 'El estado seleccionado no es válido';
        }

        return $errors;
    }

    /**
     * @param array<string, string> $data
     * @return array<string, mixed>
     */
    private function normalizeRoutinePayload(array $data): array
    {
        return [
            'member_id' => $data['member_id'] !== '' ? (int) $data['member_id'] : null,
            'name' => $data['name'],
            'goal' => $data['goal'],
            'difficulty' => $data['difficulty'],
            'duration_minutes' => (int) $data['duration_minutes'],
            'frequency' => $data['frequency'],
            'description' => $data['description'] !== '' ? $data['description'] : null,
            'status' => $data['status'],
        ];
    }

    /**
     * @param array<string, mixed> $source
     * @param int $routineId
     * @return array<string, mixed>
     */
    private function extractExerciseInput(array $source, int $routineId): array
    {
        return [
            'routine_id' => $routineId,
            'name' => trim((string) ($source['name'] ?? '')),
            'muscle_group' => trim((string) ($source['muscle_group'] ?? '')),
            'sets' => trim((string) ($source['sets'] ?? '')),
            'reps' => trim((string) ($source['reps'] ?? '')),
            'rest_seconds' => trim((string) ($source['rest_seconds'] ?? '')),
            'exercise_order' => trim((string) ($source['exercise_order'] ?? '')),
            'notes' => trim((string) ($source['notes'] ?? '')),
        ];
    }

    /**
     * SERVIDOR: Valida los campos de un ejercicio según data-model.md.
     *
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    private function validateExercise(array $data): array
    {
        $errors = [];
        $name = (string) $data['name'];
        $reps = (string) $data['reps'];
        $restSeconds = (string) $data['rest_seconds'];

        if ($name === '') {
            $errors['name'] = 'El nombre del ejercicio es requerido';
        } elseif ($this->stringLength($name) > 100) {
            $errors['name'] = 'El nombre del ejercicio no puede superar 100 caracteres';
        }

        if (!in_array((string) $data['muscle_group'], RoutineExercise::MUSCLE_GROUPS, true)) {
            $errors['muscle_group'] = 'Debe seleccionar un grupo muscular válido';
        }

        $sets = filter_var((string) $data['sets'], FILTER_VALIDATE_INT);
        if ($sets === false || $sets < 1 || $sets > 50) {
            $errors['sets'] = 'Las series deben ser un número entero entre 1 y 50';
        }

        if ($reps === '') {
            $errors['reps'] = 'Las repeticiones o duración son requeridas';
        } elseif ($this->stringLength($reps) > 50) {
            $errors['reps'] = 'Las repeticiones no pueden superar 50 caracteres';
        }

        if ($restSeconds !== '') {
            $rest = filter_var($restSeconds, FILTER_VALIDATE_INT);
            if ($rest === false || $rest < 0 || $rest > 600) {
                $errors['rest_seconds'] = 'El descanso debe ser un número entero entre 0 y 600 segundos';
            }
        }

        $order = filter_var((string) $data['exercise_order'], FILTER_VALIDATE_INT);
        if ($order === false || $order < 1) {
            $errors['exercise_order'] = 'El orden de ejecución debe ser un número entero mayor o igual a 1';
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $data
     * @param int $routineId
     * @return array<string, mixed>
     */
    private function normalizeExercisePayload(array $data, int $routineId): array
    {
        $restSeconds = (string) $data['rest_seconds'];
        $notes = (string) $data['notes'];

        return [
            'routine_id' => $routineId,
            'name' => (string) $data['name'],
            'muscle_group' => (string) $data['muscle_group'],
            'sets' => (int) $data['sets'],
            'reps' => (string) $data['reps'],
            'rest_seconds' => $restSeconds !== '' ? (int) $restSeconds : null,
            'exercise_order' => (int) $data['exercise_order'],
            'notes' => $notes !== '' ? $notes : null,
        ];
    }

    /**
     * @param mixed $value
     * @return int|null
     */
    private function parsePositiveInt($value): ?int
    {
        if ($value === null || $value === '' || is_array($value)) {
            return null;
        }

        $parsed = filter_var(trim((string) $value), FILTER_VALIDATE_INT);
        if ($parsed === false || $parsed <= 0) {
            return null;
        }

        return $parsed;
    }

    private function stringLength(string $value): int
    {
        if (function_exists('mb_strlen')) {
            return mb_strlen($value, 'UTF-8');
        }

        return strlen($value);
    }

    private function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}
