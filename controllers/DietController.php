<?php
/**
 * Controlador de Alimentación (Dieta Semanal)
 *
 * Maneja las peticiones HTTP del CLIENTE para gestionar planes de alimentación y sus comidas.
 * La validación, las reglas de negocio y el armado del cuadro semanal se ejecutan en el SERVIDOR.
 */

require_once __DIR__ . '/../models/DietPlan.php';
require_once __DIR__ . '/../models/DietMeal.php';
require_once __DIR__ . '/../models/Member.php';

class DietController
{
    private const INDEX_URL = '/index.php?controller=diet&action=index';
    private const DUPLICATE_MESSAGE = 'Ese momento ya tiene una comida registrada. Edite la existente.';

    private DietPlan $planModel;
    private DietMeal $mealModel;
    private Member $memberModel;

    public function __construct()
    {
        $this->planModel = new DietPlan();
        $this->mealModel = new DietMeal();
        $this->memberModel = new Member();
    }

    /**
     * Lista los planes aplicando filtros GET opcionales.
     *
     * @return void
     */
    public function index(): void
    {
        // SERVIDOR: Normaliza filtros recibidos desde el CLIENTE
        $filters = $this->extractFilters($_GET);
        $hasActiveFilters = ($filters['goal'] !== '' || $filters['status'] !== '' || $filters['member_id'] !== '');

        $plans = $this->planModel->getAll($filters);
        $members = $this->memberModel->getAll();

        require_once __DIR__ . '/../views/diet/index.php';
    }

    /**
     * Muestra el formulario de alta de plan.
     *
     * @return void
     */
    public function create(): void
    {
        $members = $this->memberModel->getAll();
        $errors = [];
        $plan = [
            'name' => '',
            'goal' => '',
            'daily_calories' => '',
            'member_id' => '',
            'description' => '',
            'status' => 'active',
        ];

        require_once __DIR__ . '/../views/diet/create.php';
    }

    /**
     * Procesa el POST de alta de plan.
     *
     * @return void
     */
    public function store(): void
    {
        $this->requirePost();

        $plan = $this->extractPlanInput($_POST);
        $errors = $this->validatePlan($plan);

        if (empty($errors)) {
            $this->planModel->create($this->normalizePlanPayload($plan));
            $this->redirect(self::INDEX_URL . '&success=created');
        }

        $members = $this->memberModel->getAll();
        require_once __DIR__ . '/../views/diet/create.php';
    }

    /**
     * Muestra el detalle de un plan con su cuadro semanal.
     *
     * @return void
     */
    public function show(): void
    {
        $plan = $this->findPlanOrRedirect($_GET['id'] ?? null);

        $meals = $this->mealModel->getByPlanId((int) $plan['id']);
        [$grid, $dayTotals] = $this->buildWeeklyGrid($meals);

        require_once __DIR__ . '/../views/diet/show.php';
    }

    /**
     * Muestra el formulario de edición de un plan.
     *
     * @return void
     */
    public function edit(): void
    {
        $plan = $this->findPlanOrRedirect($_GET['id'] ?? null);

        $members = $this->memberModel->getAll();
        $errors = [];

        require_once __DIR__ . '/../views/diet/edit.php';
    }

    /**
     * Procesa el POST de edición de plan.
     *
     * @return void
     */
    public function update(): void
    {
        $this->requirePost();

        $existing = $this->findPlanOrRedirect($_POST['id'] ?? null);

        $input = $this->extractPlanInput($_POST);
        $errors = $this->validatePlan($input);

        if (empty($errors)) {
            $this->planModel->update((int) $existing['id'], $this->normalizePlanPayload($input));
            $this->redirect(self::INDEX_URL . '&success=updated');
        }

        $plan = array_merge($existing, $input, ['id' => $existing['id']]);
        $members = $this->memberModel->getAll();

        require_once __DIR__ . '/../views/diet/edit.php';
    }

    /**
     * Elimina un plan y sus comidas (solo POST).
     *
     * @return void
     */
    public function delete(): void
    {
        $this->requirePost();

        $plan = $this->findPlanOrRedirect($_POST['id'] ?? null);

        if ($this->planModel->delete((int) $plan['id'])) {
            $this->redirect(self::INDEX_URL . '&success=deleted');
        }

        $this->redirect(self::INDEX_URL . '&error=delete_failed');
    }

    /**
     * Muestra el formulario para agregar una comida a un plan.
     *
     * @return void
     */
    public function createMeal(): void
    {
        $plan = $this->findPlanOrRedirect($_GET['plan_id'] ?? null);

        // SERVIDOR: Solo se preseleccionan día y tipo válidos del catálogo
        $day = trim((string) ($_GET['day'] ?? ''));
        $type = trim((string) ($_GET['meal_type'] ?? ''));
        $meal = [
            'day_of_week' => in_array($day, DietMeal::DAYS, true) ? $day : '',
            'meal_type' => in_array($type, DietMeal::MEAL_TYPES, true) ? $type : '',
            'description' => '',
            'calories' => '',
            'notes' => '',
        ];
        $errors = [];

        require_once __DIR__ . '/../views/diet/meal_create.php';
    }

    /**
     * Procesa el POST de alta de comida.
     *
     * @return void
     */
    public function storeMeal(): void
    {
        $this->requirePost();

        $plan = $this->findPlanOrRedirect($_POST['plan_id'] ?? null);
        $planId = (int) $plan['id'];

        $meal = $this->extractMealInput($_POST);
        $errors = $this->validateMeal($meal, $planId, null);

        if (empty($errors)) {
            $payload = $this->normalizeMealPayload($meal, $planId);
            if ($this->mealModel->create($payload) > 0) {
                $this->redirect($this->showUrl($planId) . '&success=created');
            }
            $errors['meal_type'] = self::DUPLICATE_MESSAGE;
        }

        require_once __DIR__ . '/../views/diet/meal_create.php';
    }

    /**
     * Muestra el formulario de edición de una comida.
     *
     * @return void
     */
    public function editMeal(): void
    {
        $meal = $this->findMealOrRedirect($_GET['id'] ?? null);
        $plan = $this->planModel->getById((int) $meal['plan_id']);
        if ($plan === false) {
            $this->redirect(self::INDEX_URL . '&error=not_found');
        }

        $errors = [];

        require_once __DIR__ . '/../views/diet/meal_edit.php';
    }

    /**
     * Procesa el POST de edición de comida. El plan se toma de la base de datos, no del formulario.
     *
     * @return void
     */
    public function updateMeal(): void
    {
        $this->requirePost();

        $existing = $this->findMealOrRedirect($_POST['id'] ?? null);
        $planId = (int) $existing['plan_id'];
        $plan = $this->planModel->getById($planId);
        if ($plan === false) {
            $this->redirect(self::INDEX_URL . '&error=not_found');
        }

        $input = $this->extractMealInput($_POST);
        $errors = $this->validateMeal($input, $planId, (int) $existing['id']);

        if (empty($errors)) {
            $payload = $this->normalizeMealPayload($input, $planId);
            if ($this->mealModel->update((int) $existing['id'], $payload)) {
                $this->redirect($this->showUrl($planId) . '&success=updated');
            }
            $errors['meal_type'] = self::DUPLICATE_MESSAGE;
        }

        $meal = array_merge($existing, $input, ['id' => $existing['id'], 'plan_id' => $existing['plan_id']]);

        require_once __DIR__ . '/../views/diet/meal_edit.php';
    }

    /**
     * Elimina una comida (solo POST).
     *
     * @return void
     */
    public function deleteMeal(): void
    {
        $this->requirePost();

        $meal = $this->findMealOrRedirect($_POST['id'] ?? null);
        $planId = (int) $meal['plan_id'];

        if ($this->mealModel->delete((int) $meal['id'])) {
            $this->redirect($this->showUrl($planId) . '&success=deleted');
        }

        $this->redirect($this->showUrl($planId) . '&error=delete_failed');
    }

    /**
     * SERVIDOR: Agrupa las comidas por día y tipo y calcula el total de calorías de cada día.
     *
     * @param array<int, array<string, mixed>> $meals
     * @return array{0: array<string, array<string, array<string, mixed>|null>>, 1: array<string, int>}
     */
    private function buildWeeklyGrid(array $meals): array
    {
        $grid = [];
        $dayTotals = [];
        foreach (DietMeal::DAYS as $day) {
            $dayTotals[$day] = 0;
            foreach (DietMeal::MEAL_TYPES as $type) {
                $grid[$day][$type] = null;
            }
        }

        foreach ($meals as $meal) {
            $day = (string) $meal['day_of_week'];
            $type = (string) $meal['meal_type'];
            if (!array_key_exists($day, $grid) || !array_key_exists($type, $grid[$day])) {
                continue;
            }
            $grid[$day][$type] = $meal;
            $dayTotals[$day] += (int) ($meal['calories'] ?? 0);
        }

        return [$grid, $dayTotals];
    }

    /**
     * SERVIDOR: Normaliza los criterios GET permitidos para el listado.
     *
     * @param array<string, mixed> $query
     * @return array<string, string>
     */
    private function extractFilters(array $query): array
    {
        $goal = trim((string) ($query['goal'] ?? ''));
        if (!in_array($goal, DietPlan::GOALS, true)) {
            $goal = '';
        }

        $status = trim((string) ($query['status'] ?? ''));
        if (!array_key_exists($status, DietPlan::STATUSES)) {
            $status = '';
        }

        $rawMember = trim((string) ($query['member_id'] ?? ''));
        $memberId = '';
        if ($rawMember === 'general') {
            $memberId = 'general';
        } elseif ($this->parsePositiveInt($rawMember) !== null) {
            $memberId = (string) $this->parsePositiveInt($rawMember);
        }

        return ['goal' => $goal, 'status' => $status, 'member_id' => $memberId];
    }

    /**
     * @param array<string, mixed> $source
     * @return array<string, string>
     */
    private function extractPlanInput(array $source): array
    {
        return [
            'name' => trim((string) ($source['name'] ?? '')),
            'goal' => trim((string) ($source['goal'] ?? '')),
            'daily_calories' => trim((string) ($source['daily_calories'] ?? '')),
            'member_id' => trim((string) ($source['member_id'] ?? '')),
            'description' => trim((string) ($source['description'] ?? '')),
            'status' => trim((string) ($source['status'] ?? 'active')),
        ];
    }

    /**
     * SERVIDOR: Valida los campos de un plan según data-model.md.
     *
     * @param array<string, string> $data
     * @return array<string, string>
     */
    private function validatePlan(array $data): array
    {
        $errors = [];

        if ($data['name'] === '') {
            $errors['name'] = 'El nombre del plan es requerido';
        } elseif ($this->stringLength($data['name']) > 100) {
            $errors['name'] = 'El nombre no puede superar 100 caracteres';
        }

        if (!in_array($data['goal'], DietPlan::GOALS, true)) {
            $errors['goal'] = 'Debe seleccionar un objetivo válido';
        }

        $calories = filter_var($data['daily_calories'], FILTER_VALIDATE_INT);
        if ($calories === false || $calories < DietPlan::MIN_CALORIES || $calories > DietPlan::MAX_CALORIES) {
            $errors['daily_calories'] = 'Las calorías diarias deben ser un número entero entre '
                . DietPlan::MIN_CALORIES . ' y ' . DietPlan::MAX_CALORIES;
        }

        if ($data['member_id'] !== '') {
            $memberId = $this->parsePositiveInt($data['member_id']);
            if ($memberId === null || $this->memberModel->getById($memberId) === false) {
                $errors['member_id'] = 'El miembro seleccionado no es válido';
            }
        }

        if (!array_key_exists($data['status'], DietPlan::STATUSES)) {
            $errors['status'] = 'El estado seleccionado no es válido';
        }

        return $errors;
    }

    /**
     * @param array<string, string> $data
     * @return array<string, mixed>
     */
    private function normalizePlanPayload(array $data): array
    {
        return [
            'member_id' => $data['member_id'] !== '' ? (int) $data['member_id'] : null,
            'name' => $data['name'],
            'goal' => $data['goal'],
            'daily_calories' => (int) $data['daily_calories'],
            'description' => $data['description'] !== '' ? $data['description'] : null,
            'status' => $data['status'],
        ];
    }

    /**
     * @param array<string, mixed> $source
     * @return array<string, string>
     */
    private function extractMealInput(array $source): array
    {
        return [
            'day_of_week' => trim((string) ($source['day_of_week'] ?? '')),
            'meal_type' => trim((string) ($source['meal_type'] ?? '')),
            'description' => trim((string) ($source['description'] ?? '')),
            'calories' => trim((string) ($source['calories'] ?? '')),
            'notes' => trim((string) ($source['notes'] ?? '')),
        ];
    }

    /**
     * SERVIDOR: Valida los campos de una comida según data-model.md.
     *
     * @param array<string, string> $data
     * @param int $planId
     * @param int|null $excludeId Comida editada (se excluye de la verificación de duplicado)
     * @return array<string, string>
     */
    private function validateMeal(array $data, int $planId, ?int $excludeId): array
    {
        $errors = [];

        $validDay = in_array($data['day_of_week'], DietMeal::DAYS, true);
        if (!$validDay) {
            $errors['day_of_week'] = 'Seleccione un día válido';
        }

        $validType = in_array($data['meal_type'], DietMeal::MEAL_TYPES, true);
        if (!$validType) {
            $errors['meal_type'] = 'Seleccione un tipo de comida válido';
        }

        if ($validDay && $validType
            && $this->mealModel->slotExists($planId, $data['day_of_week'], $data['meal_type'], $excludeId)) {
            $errors['meal_type'] = self::DUPLICATE_MESSAGE;
        }

        if ($data['description'] === '') {
            $errors['description'] = 'Describa los alimentos de la comida';
        } elseif ($this->stringLength($data['description']) > 500) {
            $errors['description'] = 'La descripción no puede superar 500 caracteres';
        }

        if ($data['calories'] !== '') {
            $calories = filter_var($data['calories'], FILTER_VALIDATE_INT);
            if ($calories === false || $calories < 0 || $calories > DietMeal::MAX_CALORIES) {
                $errors['calories'] = 'Las calorías deben ser un número entero entre 0 y ' . DietMeal::MAX_CALORIES;
            }
        }

        return $errors;
    }

    /**
     * @param array<string, string> $data
     * @param int $planId
     * @return array<string, mixed>
     */
    private function normalizeMealPayload(array $data, int $planId): array
    {
        return [
            'plan_id' => $planId,
            'day_of_week' => $data['day_of_week'],
            'meal_type' => $data['meal_type'],
            'description' => $data['description'],
            'calories' => $data['calories'] !== '' ? (int) $data['calories'] : null,
            'notes' => $data['notes'] !== '' ? $data['notes'] : null,
        ];
    }

    /**
     * SERVIDOR: Devuelve el plan o redirige con "no encontrado".
     *
     * @param mixed $rawId
     * @return array<string, mixed>
     */
    private function findPlanOrRedirect($rawId): array
    {
        $id = $this->parsePositiveInt($rawId);
        $plan = $id === null ? false : $this->planModel->getById($id);
        if ($plan === false) {
            $this->redirect(self::INDEX_URL . '&error=not_found');
        }

        return $plan;
    }

    /**
     * SERVIDOR: Devuelve la comida o redirige con "no encontrado".
     *
     * @param mixed $rawId
     * @return array<string, mixed>
     */
    private function findMealOrRedirect($rawId): array
    {
        $id = $this->parsePositiveInt($rawId);
        $meal = $id === null ? false : $this->mealModel->getById($id);
        if ($meal === false) {
            $this->redirect(self::INDEX_URL . '&error=not_found');
        }

        return $meal;
    }

    private function showUrl(int $planId): string
    {
        return '/index.php?controller=diet&action=show&id=' . $planId;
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

    /**
     * SERVIDOR: Las acciones que modifican datos solo aceptan POST.
     */
    private function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect(self::INDEX_URL);
        }
    }

    /**
     * @return never
     */
    private function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}
