<?php

/**
 * Controlador de entrenamientos: registro del día, historial y progreso (SERVIDOR)
 */

require_once __DIR__ . '/../models/Member.php';
require_once __DIR__ . '/../models/Routine.php';
require_once __DIR__ . '/../models/Assignment.php';
require_once __DIR__ . '/../models/Workout.php';
require_once __DIR__ . '/SecureController.php';
require_once __DIR__ . '/AssignmentController.php';

class WorkoutController extends SecureController
{
    private $workoutModel;
    private $memberModel;

    public function __construct()
    {
        parent::__construct();
        $this->workoutModel = new Workout();
        $this->memberModel = new Member();
    }

    public function index()
    {
        $this->showPage($this->findMember($_GET['member_id'] ?? null), $_GET['date'] ?? null, []);
    }

    public function store()
    {
        $this->requireValidPost();
        $member = $this->findMember($_POST['member_id'] ?? null);
        $date = $_POST['date'] ?? null;
        [$entries, $errors] = self::readEntries($_POST['entries'] ?? null);

        if (!AssignmentController::isDate($date)) {
            $errors[] = 'Fecha no válida';
        }
        if ($member && !$errors) {
            try {
                $this->workoutModel->record($member['id'], $date, $entries, date('Y-m-d'));
                $this->redirect($this->pageUrl($member['id'], 'created'));
            } catch (DomainException $e) {
                $errors[] = $e->getMessage();
            }
        }
        $this->showPage($member, $date, $errors);
    }

    public function delete()
    {
        $this->requireValidPost();
        $member = $this->findMember($_POST['member_id'] ?? null);
        $id = self::toInt($_POST['id'] ?? null, 1, self::MAX_ID);
        if ($member && $id !== null) {
            $this->workoutModel->delete($member['id'], $id);
        }
        $this->redirect($this->pageUrl($member ? $member['id'] : 0, 'deleted'));
    }

    /**
     * Filas del formulario. Las que dejan las series vacías se omiten (ejercicio no realizado).
     *
     * @return array{0: array, 1: string[]} entradas válidas y errores
     */
    public static function readEntries($input)
    {
        $entries = [];
        foreach (is_array($input) ? $input : [] as $exerciseId => $row) {
            if (!is_array($row) || ($row['sets'] ?? '') === '') {
                continue;
            }
            $id = self::toInt($exerciseId, 1, self::MAX_ID);
            $sets = self::toInt($row['sets'], 1, 20);
            $reps = self::toInt($row['reps'] ?? null, 1, 200);
            $weight = filter_var($row['weight'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($id === null || $sets === null || $reps === null || $weight === false || $weight < 0 || $weight > 500) {
                return [[], ['Revise series (1-20), repeticiones (1-200) y peso (0-500 kg)']];
            }
            $entries[] = ['exercise_id' => $id, 'sets' => $sets, 'reps' => $reps, 'weight' => $weight];
        }
        return [$entries, []];
    }

    private function findMember($id)
    {
        $id = self::toInt($id, 1, self::MAX_ID);
        return $id === null ? null : ($this->memberModel->getById($id) ?: null);
    }

    private function pageUrl($memberId, $success)
    {
        return '/index.php?controller=workout&action=index&member_id=' . (int) $memberId . '&success=' . $success;
    }

    private function showPage($member, $date, array $errors)
    {
        $today = date('Y-m-d');
        $date = AssignmentController::isDate($date) ? $date : $today;
        $members = $this->memberModel->getAll();
        $assignment = false;
        $planned = [];
        $workouts = [];
        $records = [];
        $progress = [];

        if ($member) {
            $assignment = $this->workoutModel->assignmentOn($member['id'], $date);
            if ($assignment) {
                $plan = (new Routine())->getPlan($assignment['routine_id']);
                $day = (int) date('N', strtotime($date));
                // En un día sin plan se ofrecen todos los ejercicios de la rutina, sin repetir
                $rows = $plan[$day] ?? array_merge(...array_values($plan) ?: [[]]);
                $planned = array_column($rows, null, 'exercise_id');
            }
            foreach ($this->workoutModel->history($member['id']) as $row) {
                $workouts[$row['workout_id']][] = $row;
            }
            $records = $this->workoutModel->records($member['id']);
            foreach ((new Assignment())->getByMember($member['id']) as $item) {
                $item['adherence'] = $this->workoutModel->assignmentAdherence($item, $today);
                $progress[] = $item;
            }
        }
        require_once __DIR__ . '/../views/workouts/index.php';
    }
}
