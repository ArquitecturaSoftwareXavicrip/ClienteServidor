<?php

/**
 * Controlador de Rutinas - SERVIDOR: atiende las peticiones HTTP del CLIENTE
 * sobre rutinas de ejercicios. Toda modificación llega por POST con token CSRF.
 */

require_once __DIR__ . '/../models/Routine.php';
require_once __DIR__ . '/../models/Exercise.php';
require_once __DIR__ . '/ExerciseController.php';
require_once __DIR__ . '/SecureController.php';

class RoutineController extends SecureController
{
    public const LEVELS = ['principiante', 'intermedio', 'avanzado'];

    private const LIST_URL = '/index.php?controller=routine&action=index';

    private $routineModel;

    public function __construct()
    {
        parent::__construct();
        $this->routineModel = new Routine();
    }

    public function index()
    {
        $routines = $this->routineModel->getAll();
        require_once __DIR__ . '/../views/routines/index.php';
    }

    public function create()
    {
        $this->showForm(null, [], []);
    }

    public function store()
    {
        $this->requireValidPost();
        [$data, $errors] = $this->readRoutine();

        if ($errors) {
            $this->showForm(null, $_POST, $errors);
            return;
        }

        $id = $this->routineModel->create($data);
        $this->redirect($this->detailUrl($id, 'created'));
    }

    public function show()
    {
        $this->showDetail($this->findRoutine($_GET['id'] ?? null), []);
    }

    public function edit()
    {
        $routine = $this->findRoutine($_GET['id'] ?? null);
        $this->showForm($routine, $routine, []);
    }

    public function update()
    {
        $this->requireValidPost();
        $routine = $this->findRoutine($_POST['id'] ?? null);
        [$data, $errors] = $this->readRoutine();

        if ($errors) {
            $this->showForm($routine, $_POST, $errors);
            return;
        }

        $this->routineModel->update($routine['id'], $data);
        $this->redirect($this->detailUrl($routine['id'], 'updated'));
    }

    public function delete()
    {
        $this->requireValidPost();
        $routine = $this->findRoutine($_POST['id'] ?? null);
        try {
            $this->routineModel->delete($routine['id']);
        } catch (DomainException $e) {
            $this->showDetail($routine, [$e->getMessage()]);
            return;
        }
        $this->redirect(self::LIST_URL . '&success=deleted');
    }

    public function addExercise()
    {
        $this->requireValidPost();
        $routine = $this->findRoutine($_POST['id'] ?? null);
        $errors = self::validateExercise($_POST);

        if (!$errors) {
            try {
                $this->routineModel->addExercise(
                    $routine['id'],
                    (int) $_POST['exercise_id'],
                    (int) $_POST['day'],
                    (int) $_POST['sets'],
                    (int) $_POST['reps'],
                    (int) $_POST['rest_seconds']
                );
                $this->redirect($this->detailUrl($routine['id'], 'created'));
            } catch (DomainException $e) {
                $errors[] = $e->getMessage();
            }
        }
        $this->showDetail($routine, $errors);
    }

    public function moveExercise()
    {
        $this->requireValidPost();
        $routine = $this->findRoutine($_POST['id'] ?? null);
        $row = self::toInt($_POST['row_id'] ?? null, 1, self::MAX_ID);
        if ($row !== null) {
            $this->routineModel->moveUp($routine['id'], $row);
        }
        $this->redirect($this->detailUrl($routine['id'], 'updated'));
    }

    public function removeExercise()
    {
        $this->requireValidPost();
        $routine = $this->findRoutine($_POST['id'] ?? null);
        $row = self::toInt($_POST['row_id'] ?? null, 1, self::MAX_ID);
        if ($row !== null) {
            $this->routineModel->removeExercise($routine['id'], $row);
        }
        $this->redirect($this->detailUrl($routine['id'], 'deleted'));
    }

    public static function validateRoutine(array $input)
    {
        $errors = [];

        if (!self::isText($input['name'] ?? null, 100)) {
            $errors['name'] = 'El nombre es requerido (máximo 100 caracteres)';
        }
        if (!self::isText($input['goal'] ?? null, 150)) {
            $errors['goal'] = 'El objetivo es requerido (máximo 150 caracteres)';
        }
        if (!in_array($input['level'] ?? null, self::LEVELS, true)) {
            $errors['level'] = 'Seleccione un nivel válido';
        }
        return $errors;
    }

    public static function validateExercise(array $input)
    {
        $errors = [];

        if (self::toInt($input['exercise_id'] ?? null, 1, self::MAX_ID) === null) {
            $errors['exercise_id'] = 'Seleccione un ejercicio';
        }
        if (self::toInt($input['day'] ?? null, 1, 7) === null) {
            $errors['day'] = 'Seleccione un día';
        }
        if (self::toInt($input['sets'] ?? null, 1, 20) === null) {
            $errors['sets'] = 'Las series deben estar entre 1 y 20';
        }
        if (self::toInt($input['reps'] ?? null, 1, 200) === null) {
            $errors['reps'] = 'Las repeticiones deben estar entre 1 y 200';
        }
        if (self::toInt($input['rest_seconds'] ?? null, 0, 600) === null) {
            $errors['rest_seconds'] = 'El descanso debe estar entre 0 y 600 segundos';
        }

        return $errors;
    }

    private function readRoutine()
    {
        $errors = self::validateRoutine($_POST);
        if ($errors) {
            return [null, $errors];
        }

        return [[
            'name' => trim($_POST['name']),
            'goal' => trim($_POST['goal']),
            'level' => $_POST['level'],
        ], []];
    }

    private function findRoutine($id)
    {
        $id = self::toInt($id, 1, self::MAX_ID);
        $routine = $id === null ? false : $this->routineModel->getById($id);

        if (!$routine) {
            $this->redirect(self::LIST_URL . '&error=not_found');
        }
        return $routine;
    }

    private function showForm($routine, array $old, array $errors)
    {
        require_once __DIR__ . '/../views/routines/form.php';
    }

    private function showDetail(array $routine, array $errors)
    {
        $plan = $this->routineModel->getPlan($routine['id']);
        $filters = ExerciseController::readFilters($_GET);
        $results = [];
        if ($filters['q'] !== '' || $filters['muscle'] !== '' || $filters['equipment'] !== '') {
            [$results] = (new Exercise())->search(...array_values($filters));
        }
        require_once __DIR__ . '/../views/routines/show.php';
    }

    private function detailUrl($id, $success)
    {
        return '/index.php?controller=routine&action=show&id=' . (int) $id . '&success=' . $success;
    }
}
