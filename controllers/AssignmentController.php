<?php

/**
 * Controlador de asignaciones de rutinas (SERVIDOR)
 */

require_once __DIR__ . '/../models/Routine.php';
require_once __DIR__ . '/../models/Assignment.php';
require_once __DIR__ . '/SecureController.php';

class AssignmentController extends SecureController
{
    private $assignmentModel;

    public function __construct()
    {
        parent::__construct();
        $this->assignmentModel = new Assignment();
    }

    public function index()
    {
        $this->showPage($this->findRoutine($_GET['routine_id'] ?? null), [], []);
    }

    public function store()
    {
        $this->requireValidPost();
        $routine = $this->findRoutine($_POST['routine_id'] ?? null);
        $errors = self::validate($_POST);

        if (!$errors) {
            try {
                $this->assignmentModel->assign(
                    $routine['id'],
                    array_unique(array_map('intval', $_POST['member_ids'])),
                    $_POST['start_date'],
                    $_POST['end_date']
                );
                $this->redirect($this->listUrl($routine['id'], 'created'));
            } catch (DomainException $e) {
                $errors[] = $e->getMessage();
            }
        }
        $this->showPage($routine, $_POST, $errors);
    }

    public function delete()
    {
        $this->requireValidPost();
        $routine = $this->findRoutine($_POST['routine_id'] ?? null);
        $id = self::toInt($_POST['id'] ?? null, 1, self::MAX_ID);
        if ($id !== null) {
            $this->assignmentModel->delete($routine['id'], $id);
        }
        $this->redirect($this->listUrl($routine['id'], 'deleted'));
    }

    public static function isDate($value)
    {
        $date = is_string($value) ? DateTime::createFromFormat('!Y-m-d', $value) : false;
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    public static function validate(array $input)
    {
        $errors = [];
        $members = $input['member_ids'] ?? [];
        $valid = is_array($members) && $members !== [];
        foreach ($valid ? $members : [] as $id) {
            $valid = $valid && self::toInt($id, 1, self::MAX_ID) !== null;
        }
        if (!$valid) {
            $errors['member_ids'] = 'Seleccione al menos un miembro';
        }

        if (!self::isDate($input['start_date'] ?? null) || !self::isDate($input['end_date'] ?? null)) {
            $errors['dates'] = 'Indique las fechas de inicio y fin';
        } elseif ($input['end_date'] < $input['start_date']) {
            $errors['dates'] = 'La fecha de fin no puede ser anterior al inicio';
        }
        return $errors;
    }

    private function findRoutine($id)
    {
        $id = self::toInt($id, 1, self::MAX_ID);
        $routine = $id === null ? false : (new Routine())->getById($id);
        if (!$routine) {
            $this->redirect('/index.php?controller=routine&action=index&error=not_found');
        }
        return $routine;
    }

    private function listUrl($routineId, $success)
    {
        return '/index.php?controller=assignment&action=index&routine_id=' . (int) $routineId . '&success=' . $success;
    }

    private function showPage(array $routine, array $old, array $errors)
    {
        $assignments = $this->assignmentModel->getByRoutine($routine['id']);
        $members = $this->assignmentModel->activeMembers();
        require_once __DIR__ . '/../views/assignments/index.php';
    }
}
