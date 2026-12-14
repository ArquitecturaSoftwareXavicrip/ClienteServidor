<?php

/**
 * Controlador del módulo Gestionar Rutinas de Ejercicio
 *
 * SERVIDOR: reglas de negocio:
 * - La rutina pertenece a un miembro ACTIVO y se entrena de 1 a 7 días por semana.
 * - Cada rutina tiene como máximo 12 ejercicios; series 1-10, repeticiones 1-100, descanso 0-600 s.
 * - Los ejercicios se agregan y quitan con POST + token CSRF desde la vista de detalle.
 */

require_once __DIR__ . '/BaseCrudController.php';
require_once __DIR__ . '/../models/Routine.php';
require_once __DIR__ . '/../models/RoutineExercise.php';

class RoutineController extends BaseCrudController
{
    /** @var Routine */
    private $routineModel;

    /** @var RoutineExercise */
    private $exerciseModel;

    public function __construct()
    {
        $this->routineModel = new Routine();
        $this->exerciseModel = new RoutineExercise();
    }

    protected function module(): string
    {
        return 'routine';
    }

    protected function title(): string
    {
        return 'Gestionar Rutinas de Ejercicio';
    }

    protected function singular(): string
    {
        return 'rutina';
    }

    protected function model(): BaseModel
    {
        return $this->routineModel;
    }

    protected function hasShow(): bool
    {
        return true;
    }

    protected function fields(): array
    {
        return [
            'member_id' => ['label' => 'Miembro', 'type' => 'member', 'required' => true],
            'name' => ['label' => 'Nombre de la rutina', 'type' => 'text', 'required' => true, 'max' => 100],
            'level' => ['label' => 'Nivel', 'type' => 'select', 'required' => true, 'options' => Routine::LEVELS],
            'goal' => ['label' => 'Objetivo', 'type' => 'select', 'required' => true, 'options' => Routine::GOALS],
            'days_per_week' => [
                'label' => 'Días por semana',
                'type' => 'int',
                'required' => true,
                'min' => 1,
                'max' => 7,
                'default' => '3',
            ],
            'start_date' => ['label' => 'Fecha de inicio', 'type' => 'date', 'required' => true],
            'notes' => ['label' => 'Notas', 'type' => 'textarea', 'max' => 1000],
        ];
    }

    protected function listColumns(): array
    {
        return [
            'member_name' => 'Miembro',
            'name' => 'Rutina',
            'level' => 'Nivel',
            'goal' => 'Objetivo',
            'days_per_week' => 'Días/semana',
            'start_date' => 'Inicio',
            'exercise_count' => 'Ejercicios',
        ];
    }

    protected function businessRules(array $data, array $errors, ?int $id): array
    {
        if (!isset($errors['member_id']) && $data['member_id'] !== null) {
            $member = (new Member())->getById($data['member_id']);
            if ($member !== false && ($member['status'] ?? 'active') !== 'active') {
                $errors['member_id'] = 'Solo se asignan rutinas a miembros activos';
            }
        }
        return $errors;
    }

    /** GET: detalle de la rutina con sus ejercicios */
    public function show(): void
    {
        $id = $this->intParam($_GET['id'] ?? null);
        $routine = $id === null ? false : $this->routineModel->getWithMember($id);
        if ($routine === false) {
            $this->redirect('index&error=not_found');
        }
        $this->renderShow($routine, $this->blankExercise(), []);
    }

    /** POST: agrega un ejercicio a la rutina */
    public function addExercise(): void
    {
        $this->requireValidPost();
        $routineId = $this->intParam($_POST['routine_id'] ?? null);
        $routine = $routineId === null ? false : $this->routineModel->getWithMember($routineId);
        if ($routine === false) {
            $this->redirect('index&error=not_found');
        }

        [$form, $data, $errors] = $this->validateExercise($_POST);
        if ($this->exerciseModel->countByRoutine($routineId) >= RoutineExercise::MAX_PER_ROUTINE) {
            $errors['exercise'] = 'La rutina ya tiene el máximo de '
                . RoutineExercise::MAX_PER_ROUTINE . ' ejercicios';
        }

        if (empty($errors)) {
            $data['routine_id'] = $routineId;
            $this->exerciseModel->create($data);
            $this->redirect('show&id=' . $routineId . '&success=updated');
        }
        $this->renderShow($routine, $form, $errors);
    }

    /** POST: quita un ejercicio de la rutina */
    public function deleteExercise(): void
    {
        $this->requireValidPost();
        $routineId = $this->intParam($_POST['routine_id'] ?? null);
        $exerciseId = $this->intParam($_POST['exercise_id'] ?? null);
        if ($routineId === null || $exerciseId === null) {
            $this->redirect('index&error=not_found');
        }
        $ok = $this->exerciseModel->deleteFromRoutine($exerciseId, $routineId);
        $this->redirect('show&id=' . $routineId . ($ok ? '&success=deleted' : '&error=delete_failed'));
    }

    /**
     * SERVIDOR: valida un ejercicio enviado por el CLIENTE
     *
     * @param array<string, mixed> $input
     * @return array{0: array<string, string>, 1: array<string, mixed>, 2: array<string, string>}
     */
    private function validateExercise(array $input): array
    {
        $form = $this->blankExercise();
        foreach (array_keys($form) as $key) {
            $form[$key] = is_string($input[$key] ?? null) ? trim($input[$key]) : '';
        }
        $errors = [];
        if ($form['exercise'] === '') {
            $errors['exercise'] = 'El nombre del ejercicio es obligatorio';
        } elseif (mb_strlen($form['exercise']) > 100) {
            $errors['exercise'] = 'Máximo 100 caracteres';
        }
        $limits = [
            'sets' => [1, 10, 'Series'],
            'reps' => [1, 100, 'Repeticiones'],
            'rest_seconds' => [0, 600, 'Descanso'],
        ];
        $data = ['exercise' => $form['exercise']];
        foreach ($limits as $key => [$min, $max, $label]) {
            $range = ['options' => ['min_range' => $min, 'max_range' => $max]];
            $value = filter_var($form[$key], FILTER_VALIDATE_INT, $range);
            if ($value === false) {
                $errors[$key] = $label . ': entero entre ' . $min . ' y ' . $max;
            }
            $data[$key] = $value === false ? null : $value;
        }
        return [$form, $data, $errors];
    }

    /**
     * @return array<string, string>
     */
    private function blankExercise(): array
    {
        return ['exercise' => '', 'sets' => '3', 'reps' => '12', 'rest_seconds' => '60'];
    }

    /**
     * @param array<string, mixed> $routine
     * @param array<string, string> $exerciseForm
     * @param array<string, string> $errors
     */
    private function renderShow(array $routine, array $exerciseForm, array $errors): void
    {
        $exercises = $this->exerciseModel->getByRoutine((int) $routine['id']);
        // SERVIDOR: calcula el volumen semanal (series totales × días por semana)
        $totalSets = array_sum(array_map(static function (array $e): int {
            return (int) $e['sets'];
        }, $exercises));
        $this->render('routines/show', [
            'routine' => $routine,
            'exercises' => $exercises,
            'exerciseForm' => $exerciseForm,
            'errors' => $errors,
            'weeklySets' => $totalSets * (int) $routine['days_per_week'],
            'maxExercises' => RoutineExercise::MAX_PER_ROUTINE,
        ]);
    }
}
