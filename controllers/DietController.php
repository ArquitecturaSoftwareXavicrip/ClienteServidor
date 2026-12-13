<?php

/**
 * Controlador de Alimentación - Dieta Semanal
 *
 * Este controlador maneja las peticiones HTTP del CLIENTE y coordina
 * la comunicación entre la VISTA (cliente) y el MODELO (servidor).
 *
 * Flujo Cliente-Servidor:
 * 1. CLIENTE envía petición HTTP → SERVIDOR (este controlador)
 * 2. SERVIDOR valida y aplica las reglas de negocio → MODELO accede a la BD
 * 3. SERVIDOR genera respuesta HTML (o redirección) → CLIENTE la muestra
 *
 * Toda la lógica de negocio (validaciones, totales de calorías, protección
 * CSRF) ocurre aquí, en el SERVIDOR. Las vistas solo presentan los datos.
 */

require_once __DIR__ . '/../models/DietPlan.php';
require_once __DIR__ . '/../models/DietMeal.php';
require_once __DIR__ . '/../models/Member.php';

class DietController
{
    /** Margen (en %) para considerar que un día cumple la meta calórica */
    private const CALORIE_TOLERANCE = 0.10;

    /** @var DietPlan */
    private $dietPlanModel;

    /** @var DietMeal */
    private $dietMealModel;

    /** @var Member */
    private $memberModel;

    public function __construct()
    {
        $this->dietPlanModel = new DietPlan();
        $this->dietMealModel = new DietMeal();
        $this->memberModel = new Member();
    }

    /**
     * Maneja la petición GET del CLIENTE para listar planes de dieta
     */
    public function index(): void
    {
        // SERVIDOR: Obtiene datos de la base de datos
        $plans = $this->dietPlanModel->getAll();
        $goals = DietPlan::GOALS;
        $csrfToken = $this->csrfToken();

        // SERVIDOR: Genera respuesta HTML para el CLIENTE
        require_once __DIR__ . '/../views/diets/index.php';
    }

    /**
     * Maneja la petición GET del CLIENTE para ver la vista semanal de un plan
     */
    public function show(): void
    {
        // SERVIDOR: Castea y valida el ID recibido del CLIENTE
        $id = $this->intParam($_GET['id'] ?? null);
        $plan = $id !== null ? $this->dietPlanModel->getById($id) : false;

        if (!$plan) {
            $this->redirect('index&error=not_found');
        }

        // SERVIDOR: Prepara la grilla semanal y calcula los totales (lógica de negocio)
        $grid = $this->dietMealModel->getGridByPlanId((int) $plan['id']);
        $summary = $this->buildCalorieSummary($grid, (int) $plan['daily_calories']);
        $weekDates = $this->buildWeekDates($plan['week_start_date']);
        $days = DietMeal::DAYS;
        $mealTypes = DietMeal::MEAL_TYPES;
        $goals = DietPlan::GOALS;
        $csrfToken = $this->csrfToken();

        // SERVIDOR: Genera respuesta HTML para el CLIENTE
        require_once __DIR__ . '/../views/diets/show.php';
    }

    /**
     * Maneja la petición GET del CLIENTE para mostrar formulario de creación
     */
    public function create(): void
    {
        // SERVIDOR: Valores iniciales del formulario (semana actual, desde el lunes)
        $form = [
            'member_id' => '',
            'name' => '',
            'goal' => 'maintenance',
            'week_start_date' => (new DateTimeImmutable('monday this week'))->format('Y-m-d'),
            'daily_calories' => '',
            'notes' => ''
        ];
        $formMeals = [];
        $errors = [];

        $this->renderForm('create', $form, $formMeals, $errors);
    }

    /**
     * Maneja la petición POST del CLIENTE para crear un nuevo plan
     */
    public function store(): void
    {
        // SERVIDOR: Solo acepta POST con token CSRF válido
        $this->requireValidPost();

        // SERVIDOR: Normaliza y valida los datos recibidos del CLIENTE
        [$form, $formMeals] = $this->readInput($_POST);
        [$errors, $data, $meals] = $this->validate($form, $formMeals);

        if (empty($errors)) {
            // SERVIDOR: Guarda en base de datos
            $id = $this->dietPlanModel->create($data, $meals);

            // SERVIDOR: Redirige al CLIENTE a la vista semanal del plan creado
            $this->redirect('show&id=' . $id . '&success=created');
        }

        // SERVIDOR: Devuelve formulario con errores al CLIENTE
        $this->renderForm('create', $form, $formMeals, $errors);
    }

    /**
     * Maneja la petición GET del CLIENTE para mostrar formulario de edición
     */
    public function edit(): void
    {
        $id = $this->intParam($_GET['id'] ?? null);
        $plan = $id !== null ? $this->dietPlanModel->getById($id) : false;

        if (!$plan) {
            $this->redirect('index&error=not_found');
        }

        // SERVIDOR: Carga los datos actuales del plan en el formulario
        $form = [
            'id' => (int) $plan['id'],
            'member_id' => (string) $plan['member_id'],
            'name' => $plan['name'],
            'goal' => $plan['goal'],
            'week_start_date' => $plan['week_start_date'],
            'daily_calories' => (string) $plan['daily_calories'],
            'notes' => $plan['notes'] ?? ''
        ];
        $formMeals = [];
        foreach ($this->dietMealModel->getGridByPlanId((int) $plan['id']) as $day => $types) {
            foreach ($types as $type => $meal) {
                $formMeals[$day][$type] = [
                    'description' => $meal['description'],
                    'calories' => (string) $meal['calories']
                ];
            }
        }
        $errors = [];

        $this->renderForm('edit', $form, $formMeals, $errors);
    }

    /**
     * Maneja la petición POST del CLIENTE para actualizar un plan
     */
    public function update(): void
    {
        // SERVIDOR: Solo acepta POST con token CSRF válido
        $this->requireValidPost();

        $id = $this->intParam($_POST['id'] ?? null);
        if ($id === null || !$this->dietPlanModel->getById($id)) {
            $this->redirect('index&error=not_found');
        }

        // SERVIDOR: Normaliza y valida los datos del CLIENTE
        [$form, $formMeals] = $this->readInput($_POST);
        $form['id'] = $id;
        [$errors, $data, $meals] = $this->validate($form, $formMeals, $id);

        if (empty($errors)) {
            // SERVIDOR: Actualiza en base de datos
            $this->dietPlanModel->update($id, $data, $meals);

            // SERVIDOR: Redirige al CLIENTE
            $this->redirect('show&id=' . $id . '&success=updated');
        }

        // SERVIDOR: Devuelve formulario con errores
        $this->renderForm('edit', $form, $formMeals, $errors);
    }

    /**
     * Maneja la petición POST del CLIENTE para eliminar un plan
     * (se usa POST y no GET para que un simple enlace no pueda borrar datos)
     */
    public function delete(): void
    {
        // SERVIDOR: Solo acepta POST con token CSRF válido
        $this->requireValidPost();

        $id = $this->intParam($_POST['id'] ?? null);

        if ($id !== null && $this->dietPlanModel->delete($id)) {
            // SERVIDOR: Elimina de la base de datos (las comidas se borran en cascada)
            $this->redirect('index&success=deleted');
        }

        $this->redirect('index&error=delete_failed');
    }

    /**
     * SERVIDOR: Carga los datos auxiliares y genera el formulario (crear/editar)
     *
     * @param string $view 'create' o 'edit'
     * @param array $form Valores del plan a mostrar
     * @param array $formMeals Valores de la grilla de comidas a mostrar
     * @param array $errors Errores de validación
     */
    private function renderForm(string $view, array $form, array $formMeals, array $errors): void
    {
        $members = $this->memberModel->getAll();
        $goals = DietPlan::GOALS;
        $days = DietMeal::DAYS;
        $mealTypes = DietMeal::MEAL_TYPES;
        $csrfToken = $this->csrfToken();

        if ($view === 'edit') {
            require_once __DIR__ . '/../views/diets/edit.php';
        } else {
            require_once __DIR__ . '/../views/diets/create.php';
        }
    }

    /**
     * SERVIDOR: Normaliza los datos recibidos del CLIENTE (siempre como string)
     *
     * @param array $input Datos crudos ($_POST)
     * @return array [form, formMeals]
     */
    private function readInput(array $input): array
    {
        $form = [];
        foreach (['member_id', 'name', 'goal', 'week_start_date', 'daily_calories', 'notes'] as $field) {
            $form[$field] = isset($input[$field]) && is_string($input[$field]) ? trim($input[$field]) : '';
        }

        // SERVIDOR: Se conservan las claves recibidas (aunque sean inválidas) para validarlas después
        $formMeals = [];
        $rawMeals = isset($input['meals']) && is_array($input['meals']) ? $input['meals'] : [];
        foreach ($rawMeals as $day => $types) {
            if (!is_array($types)) {
                $formMeals[(string) $day] = [];
                continue;
            }
            foreach ($types as $type => $meal) {
                $meal = is_array($meal) ? $meal : [];
                $formMeals[(string) $day][(string) $type] = [
                    'description' => isset($meal['description']) && is_string($meal['description'])
                        ? trim($meal['description']) : '',
                    'calories' => isset($meal['calories']) && is_string($meal['calories'])
                        ? trim($meal['calories']) : ''
                ];
            }
        }

        return [$form, $formMeals];
    }

    /**
     * SERVIDOR: Valida los datos recibidos del CLIENTE (reglas de negocio)
     *
     * @param array $form Datos del plan (strings)
     * @param array $formMeals Grilla de comidas (strings)
     * @param int|null $excludeId ID del plan en edición
     * @return array [errores, datos del plan tipados, grilla de comidas tipada]
     */
    private function validate(array $form, array $formMeals, ?int $excludeId = null): array
    {
        $errors = [];

        // Miembro: obligatorio, entero y existente en la base de datos
        $memberId = $this->intParam($form['member_id']);
        if ($memberId === null) {
            $errors['member_id'] = 'Debe seleccionar un miembro';
        } elseif (!$this->memberModel->getById($memberId)) {
            $errors['member_id'] = 'El miembro seleccionado no existe';
        }

        // Nombre del plan: obligatorio, máximo 100 caracteres
        if ($form['name'] === '') {
            $errors['name'] = 'El nombre del plan es requerido';
        } elseif (mb_strlen($form['name']) > 100) {
            $errors['name'] = 'El nombre no puede superar los 100 caracteres';
        }

        // Objetivo: debe ser uno de los valores permitidos
        if (!array_key_exists($form['goal'], DietPlan::GOALS)) {
            $errors['goal'] = 'Debe seleccionar un objetivo válido';
        }

        // Fecha de inicio: fecha válida y debe ser lunes
        $weekStart = DateTimeImmutable::createFromFormat('!Y-m-d', $form['week_start_date']);
        if ($weekStart === false || $weekStart->format('Y-m-d') !== $form['week_start_date']) {
            $errors['week_start_date'] = 'La fecha de inicio de la semana es requerida (AAAA-MM-DD)';
        } elseif ($weekStart->format('N') !== '1') {
            $errors['week_start_date'] = 'La semana debe iniciar un lunes';
        } elseif (
            $memberId !== null
            && $this->dietPlanModel->existsForMemberWeek($memberId, $form['week_start_date'], $excludeId)
        ) {
            $errors['week_start_date'] = 'Este miembro ya tiene un plan para esa semana';
        }

        // Calorías diarias objetivo: entero entre 1 y 10000
        $dailyCalories = filter_var(
            $form['daily_calories'],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 10000]]
        );
        if ($dailyCalories === false) {
            $errors['daily_calories'] = 'Las calorías diarias deben ser un número entero entre 1 y 10000';
        }

        // Notas: opcionales, máximo 1000 caracteres
        if (mb_strlen($form['notes']) > 1000) {
            $errors['notes'] = 'Las notas no pueden superar los 1000 caracteres';
        }

        // Comidas: día y tipo válidos, descripción obligatoria si la casilla se usa, calorías >= 0
        $meals = [];
        foreach ($formMeals as $day => $types) {
            foreach ($types as $type => $meal) {
                $key = 'meals.' . $day . '.' . $type;

                if (!array_key_exists($day, DietMeal::DAYS) || !array_key_exists($type, DietMeal::MEAL_TYPES)) {
                    $errors['meals'] = 'Se recibió un día o tipo de comida no válido';
                    continue;
                }
                if ($meal['description'] === '' && $meal['calories'] === '') {
                    continue; // Casilla vacía: no hay comida para ese día y tipo
                }
                if ($meal['description'] === '') {
                    $errors[$key] = 'Falta la descripción';
                    continue;
                }
                if (mb_strlen($meal['description']) > 255) {
                    $errors[$key] = 'Máximo 255 caracteres';
                    continue;
                }

                $calories = $meal['calories'] === '' ? 0 : filter_var(
                    $meal['calories'],
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 0, 'max_range' => 5000]]
                );
                if ($calories === false) {
                    $errors[$key] = 'Calorías: entero entre 0 y 5000';
                    continue;
                }

                $meals[$day][$type] = ['description' => $meal['description'], 'calories' => $calories];
            }
        }

        $data = [
            'member_id' => $memberId,
            'name' => $form['name'],
            'goal' => $form['goal'],
            'week_start_date' => $form['week_start_date'],
            'daily_calories' => $dailyCalories,
            'notes' => $form['notes']
        ];

        return [$errors, $data, $meals];
    }

    /**
     * SERVIDOR: Calcula el total de calorías por día y lo compara con la meta
     *
     * @param array $grid Grilla [día][tipo] => comida
     * @param int $target Calorías diarias objetivo
     * @return array Resumen por día y semanal
     */
    private function buildCalorieSummary(array $grid, int $target): array
    {
        $perDay = [];
        $weekTotal = 0;
        $daysWithMeals = 0;

        foreach (array_keys(DietMeal::DAYS) as $day) {
            $total = 0;
            foreach ($grid[$day] ?? [] as $meal) {
                $total += $meal['calories'];
            }

            if (empty($grid[$day])) {
                $status = 'empty';
                $label = 'Sin comidas';
            } elseif ($total > $target * (1 + self::CALORIE_TOLERANCE)) {
                $status = 'over';
                $label = 'Excede la meta';
            } elseif ($total < $target * (1 - self::CALORIE_TOLERANCE)) {
                $status = 'under';
                $label = 'Bajo la meta';
            } else {
                $status = 'ok';
                $label = 'En la meta';
            }

            $perDay[$day] = ['total' => $total, 'status' => $status, 'label' => $label];
            $weekTotal += $total;
            if (!empty($grid[$day])) {
                $daysWithMeals++;
            }
        }

        return [
            'per_day' => $perDay,
            'week_total' => $weekTotal,
            'week_target' => $target * 7,
            'average' => $daysWithMeals > 0 ? (int) round($weekTotal / $daysWithMeals) : 0
        ];
    }

    /**
     * SERVIDOR: Calcula la fecha de cada día de la semana a partir del lunes
     *
     * @param string $weekStart Fecha del lunes (Y-m-d)
     * @return array [día] => 'dd/mm'
     */
    private function buildWeekDates(string $weekStart): array
    {
        $dates = [];
        $monday = new DateTimeImmutable($weekStart);
        $offset = 0;
        foreach (array_keys(DietMeal::DAYS) as $day) {
            $dates[$day] = $monday->modify('+' . $offset . ' days')->format('d/m');
            $offset++;
        }
        return $dates;
    }

    /**
     * SERVIDOR: Convierte un parámetro del CLIENTE en entero positivo o null
     *
     * @param mixed $value Valor recibido
     * @return int|null
     */
    private function intParam($value): ?int
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false ? null : $id;
    }

    /**
     * SERVIDOR: Inicia la sesión PHP (necesaria para el token CSRF)
     */
    private function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start([
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
                'use_strict_mode' => true
            ]);
        }
    }

    /**
     * SERVIDOR: Devuelve el token CSRF de la sesión (lo crea si no existe)
     *
     * @return string Token que la VISTA incluye como campo oculto
     */
    private function csrfToken(): string
    {
        $this->startSession();
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * SERVIDOR: Rechaza la petición si no es POST o si el token CSRF no coincide
     */
    private function requireValidPost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->redirect('index&error=invalid_request');
        }

        $this->startSession();
        $sent = $_POST['csrf_token'] ?? '';
        $expected = $_SESSION['csrf_token'] ?? '';

        if (!is_string($sent) || !is_string($expected) || $expected === '' || !hash_equals($expected, $sent)) {
            $this->redirect('index&error=invalid_request');
        }
    }

    /**
     * SERVIDOR: Redirige al CLIENTE dentro del módulo (patrón POST-Redirect-GET)
     *
     * Se usa una ruta relativa al host ("/index.php?...") para que la
     * redirección funcione igual si el CLIENTE accede por el proxy del
     * nodo cliente o directamente al nodo servidor.
     *
     * @param string $query Acción y parámetros, p. ej. 'index&success=created'
     * @return never
     */
    private function redirect(string $query): void
    {
        header('Location: /index.php?controller=diet&action=' . $query);
        exit;
    }
}
