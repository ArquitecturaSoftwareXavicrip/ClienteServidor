<?php

/**
 * Controlador de Alimentación (SERVIDOR): dietas, su plan semanal de comidas
 * y su asignación a miembros. Toda modificación llega por POST con token CSRF.
 */

require_once __DIR__ . '/../models/Diet.php';
require_once __DIR__ . '/../models/Member.php';
require_once __DIR__ . '/../models/Routine.php';
require_once __DIR__ . '/SecureController.php';

class DietController extends SecureController
{
    public const MEALS = [
        'desayuno' => 'Desayuno',
        'media_manana' => 'Media mañana',
        'almuerzo' => 'Almuerzo',
        'merienda' => 'Merienda',
        'cena' => 'Cena',
    ];

    private const LIST_URL = '/index.php?controller=diet&action=index';

    private $dietModel;

    public function __construct()
    {
        parent::__construct();
        $this->dietModel = new Diet();
    }

    public function index()
    {
        $diets = $this->dietModel->getAll();
        require_once __DIR__ . '/../views/diets/index.php';
    }

    public function create()
    {
        $this->showForm(null, [], []);
    }

    public function store()
    {
        $this->requireValidPost();
        [$data, $errors] = self::readDiet($_POST);
        if ($errors) {
            $this->showForm(null, $_POST, $errors);
            return;
        }
        $id = $this->dietModel->create($data);
        $this->redirect($this->detailUrl($id, 'created'));
    }

    public function show()
    {
        $this->showDetail($this->findDiet($_GET['id'] ?? null), [], []);
    }

    public function edit()
    {
        $diet = $this->findDiet($_GET['id'] ?? null);
        $this->showForm($diet, $diet, []);
    }

    public function update()
    {
        $this->requireValidPost();
        $diet = $this->findDiet($_POST['id'] ?? null);
        [$data, $errors] = self::readDiet($_POST);
        if ($errors) {
            $this->showForm($diet, $_POST, $errors);
            return;
        }
        $this->dietModel->update($diet['id'], $data);
        $this->redirect($this->detailUrl($diet['id'], 'updated'));
    }

    public function delete()
    {
        $this->requireValidPost();
        $diet = $this->findDiet($_POST['id'] ?? null);
        try {
            $this->dietModel->delete($diet['id']);
        } catch (DomainException $e) {
            $this->showDetail($diet, [$e->getMessage()], []);
            return;
        }
        $this->redirect(self::LIST_URL . '&success=deleted');
    }

    public function setMeal()
    {
        $this->requireValidPost();
        $diet = $this->findDiet($_POST['id'] ?? null);
        [$meal, $errors] = self::readMeal($_POST);
        if ($errors) {
            $this->showDetail($diet, array_values($errors), $_POST);
            return;
        }
        $this->dietModel->setMeal($diet['id'], $meal['day'], $meal['meal'], $meal['description'], $meal['calories']);
        $this->redirect($this->detailUrl($diet['id'], 'updated'));
    }

    public function removeMeal()
    {
        $this->requireValidPost();
        $diet = $this->findDiet($_POST['id'] ?? null);
        $row = self::toInt($_POST['meal_id'] ?? null, 1, self::MAX_ID);
        if ($row !== null) {
            $this->dietModel->removeMeal($diet['id'], $row);
        }
        $this->redirect($this->detailUrl($diet['id'], 'deleted'));
    }

    public function copyDay()
    {
        $this->requireValidPost();
        $diet = $this->findDiet($_POST['id'] ?? null);
        $from = self::toInt($_POST['from'] ?? null, 1, 7);
        $to = self::toInt($_POST['to'] ?? null, 1, 7);
        if ($from === null || $to === null || $from === $to) {
            $this->showDetail($diet, ['Elija dos días distintos para copiar'], []);
            return;
        }
        $this->dietModel->copyDay($diet['id'], $from, $to);
        $this->redirect($this->detailUrl($diet['id'], 'updated'));
    }

    public function assign()
    {
        $this->requireValidPost();
        $diet = $this->findDiet($_POST['id'] ?? null);
        $errors = self::validateAssignment($_POST);
        if (!$errors) {
            try {
                $this->dietModel->assign($diet['id'], (int) $_POST['member_id'], $_POST['start_date'], $_POST['end_date']);
                $this->redirect($this->detailUrl($diet['id'], 'created'));
            } catch (DomainException $e) {
                $errors[] = $e->getMessage();
            }
        }
        $this->showDetail($diet, array_values($errors), $_POST);
    }

    public function unassign()
    {
        $this->requireValidPost();
        $diet = $this->findDiet($_POST['id'] ?? null);
        $row = self::toInt($_POST['assignment_id'] ?? null, 1, self::MAX_ID);
        if ($row !== null) {
            $this->dietModel->unassign($diet['id'], $row);
        }
        $this->redirect($this->detailUrl($diet['id'], 'deleted'));
    }

    public static function readDiet(array $input)
    {
        $errors = [];
        if (!self::isText($input['name'] ?? null, 100)) {
            $errors['name'] = 'El nombre es requerido (máximo 100 caracteres)';
        }
        if (!self::isText($input['goal'] ?? null, 150)) {
            $errors['goal'] = 'El objetivo es requerido (máximo 150 caracteres)';
        }
        $calories = self::toInt($input['daily_calories'] ?? null, 800, 6000);
        if ($calories === null) {
            $errors['daily_calories'] = 'Las calorías diarias deben estar entre 800 y 6000';
        }
        if ($errors) {
            return [null, $errors];
        }
        return [['name' => trim($input['name']), 'goal' => trim($input['goal']), 'daily_calories' => $calories], []];
    }

    public static function readMeal(array $input)
    {
        $errors = [];
        $day = self::toInt($input['day'] ?? null, 1, 7);
        if ($day === null) {
            $errors['day'] = 'Seleccione un día';
        }
        if (!is_string($input['meal'] ?? null) || !isset(self::MEALS[$input['meal']])) {
            $errors['meal'] = 'Seleccione una comida';
        }
        if (!self::isText($input['description'] ?? null, 300)) {
            $errors['description'] = 'Describa la comida (máximo 300 caracteres)';
        }
        $calories = null;
        if (($input['calories'] ?? '') !== '') {
            $calories = self::toInt($input['calories'], 0, 3000);
            if ($calories === null) {
                $errors['calories'] = 'Las calorías de la comida deben estar entre 0 y 3000';
            }
        }
        if ($errors) {
            return [null, $errors];
        }
        return [[
            'day' => $day,
            'meal' => $input['meal'],
            'description' => trim($input['description']),
            'calories' => $calories,
        ], []];
    }

    public static function validateAssignment(array $input)
    {
        $errors = [];
        if (self::toInt($input['member_id'] ?? null, 1, self::MAX_ID) === null) {
            $errors['member_id'] = 'Seleccione un miembro';
        }
        if (!self::isDate($input['start_date'] ?? null) || !self::isDate($input['end_date'] ?? null)) {
            $errors['dates'] = 'Las fechas no son válidas';
        } elseif ($input['end_date'] < $input['start_date']) {
            $errors['dates'] = 'La fecha de fin no puede ser anterior a la de inicio';
        }
        return $errors;
    }

    /** Calorías planificadas por día: [1 => 2100, ...] (función pura, probada sin base) */
    public static function dailyTotals(array $plan)
    {
        $totals = [];
        foreach (array_keys(Routine::DAYS) as $day) {
            $totals[$day] = 0;
            foreach ($plan[$day] ?? [] as $row) {
                $totals[$day] += (int) ($row['calories'] ?? 0);
            }
        }
        return $totals;
    }

    private function findDiet($id)
    {
        $id = self::toInt($id, 1, self::MAX_ID);
        $diet = $id === null ? false : $this->dietModel->getById($id);
        if (!$diet) {
            $this->redirect(self::LIST_URL . '&error=not_found');
        }
        return $diet;
    }

    private function showForm($diet, array $old, array $errors)
    {
        $old = array_filter($old, 'is_scalar');
        require_once __DIR__ . '/../views/diets/form.php';
    }

    private function showDetail(array $diet, array $errors, array $old)
    {
        $plan = $this->dietModel->getPlan($diet['id']);
        $totals = self::dailyTotals($plan);
        $assignments = $this->dietModel->getAssignments($diet['id']);
        $members = (new Member())->getActive();
        $days = Routine::DAYS;
        $old = array_filter($old, 'is_scalar');
        require_once __DIR__ . '/../views/diets/show.php';
    }

    private function detailUrl($id, $success)
    {
        return '/index.php?controller=diet&action=show&id=' . (int) $id . '&success=' . $success;
    }
}
