<?php

/**
 * Controlador de Rutinas - SERVIDOR: atiende las peticiones HTTP del CLIENTE
 * sobre rutinas de ejercicios. Toda modificación llega por POST con token CSRF.
 */

require_once __DIR__ . '/../models/Routine.php';
require_once __DIR__ . '/../models/Member.php';

class RoutineController
{
    public const LEVELS = ['principiante', 'intermedio', 'avanzado'];

    private const LIST_URL = '/index.php?controller=routine&action=index';

    private $routineModel;
    private $memberModel;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict']);
        }
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        $this->routineModel = new Routine();
        $this->memberModel = new Member();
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
        $this->routineModel->delete($routine['id']);
        $this->redirect(self::LIST_URL . '&success=deleted');
    }

    public function addExercise()
    {
        $this->requireValidPost();
        $routine = $this->findRoutine($_POST['id'] ?? null);
        $errors = self::validateExercise($_POST);

        if ($errors) {
            $this->showDetail($routine, $errors);
            return;
        }

        $this->routineModel->addExercise($routine['id'], [
            'name' => trim($_POST['name']),
            'sets' => (int) $_POST['sets'],
            'reps' => (int) $_POST['reps'],
            'rest_seconds' => (int) $_POST['rest_seconds'],
        ]);
        $this->redirect($this->detailUrl($routine['id'], 'created'));
    }

    public function deleteExercise()
    {
        $this->requireValidPost();
        $routine = $this->findRoutine($_POST['id'] ?? null);
        $exerciseId = self::toInt($_POST['exercise_id'] ?? null, 1, PHP_INT_MAX);

        if ($exerciseId !== null) {
            $this->routineModel->deleteExercise($routine['id'], $exerciseId);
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
        $member = $input['member_id'] ?? '';
        if ($member !== '' && self::toInt($member, 1, 2147483647) === null) {
            $errors['member_id'] = 'Miembro no válido';
        }

        return $errors;
    }

    public static function validateExercise(array $input)
    {
        $errors = [];

        if (!self::isText($input['name'] ?? null, 100)) {
            $errors['name'] = 'El ejercicio es requerido (máximo 100 caracteres)';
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

    private static function isText($value, $max)
    {
        // Cuenta caracteres (no bytes) sin depender de la extensión mbstring
        return is_string($value) && trim($value) !== ''
            && preg_match('/^.{1,' . $max . '}$/us', trim($value)) === 1;
    }

    private static function toInt($value, $min, $max)
    {
        $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        return $int === false ? null : $int;
    }

    private function readRoutine()
    {
        $errors = self::validateRoutine($_POST);
        if ($errors) {
            return [null, $errors];
        }

        $memberId = self::toInt($_POST['member_id'] ?? '', 1, 2147483647);
        if ($memberId !== null && !$this->memberModel->getById($memberId)) {
            return [null, ['member_id' => 'El miembro no existe']];
        }

        return [[
            'name' => trim($_POST['name']),
            'goal' => trim($_POST['goal']),
            'level' => $_POST['level'],
            'member_id' => $memberId,
        ], []];
    }

    private function findRoutine($id)
    {
        $id = self::toInt($id, 1, 2147483647);
        $routine = $id === null ? false : $this->routineModel->getById($id);

        if (!$routine) {
            $this->redirect(self::LIST_URL . '&error=not_found');
        }
        return $routine;
    }

    private function requireValidPost()
    {
        $token = $_POST['csrf'] ?? '';
        if (
            $_SERVER['REQUEST_METHOD'] !== 'POST'
            || !is_string($token)
            || !hash_equals($_SESSION['csrf'], $token)
        ) {
            http_response_code(403);
            die('Petición no autorizada');
        }
    }

    private function showForm($routine, array $old, array $errors)
    {
        $members = $this->memberModel->getAll();
        require_once __DIR__ . '/../views/routines/form.php';
    }

    private function showDetail(array $routine, array $errors)
    {
        $exercises = $this->routineModel->getExercises($routine['id']);
        require_once __DIR__ . '/../views/routines/show.php';
    }

    private function detailUrl($id, $success)
    {
        return '/index.php?controller=routine&action=show&id=' . (int) $id . '&success=' . $success;
    }

    private function redirect($url)
    {
        header('Location: ' . $url);
        exit;
    }
}
