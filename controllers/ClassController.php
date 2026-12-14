<?php

declare(strict_types=1);

/**
 * Controlador de Clases (integrado con Instructores según ADR-003).
 */
class ClassController
{
    private ClassModel $classModel;
    private Instructor $instructorModel;

    public function __construct(?ClassModel $classModel = null, ?Instructor $instructorModel = null)
    {
        $this->classModel = $classModel ?? new ClassModel();
        $this->instructorModel = $instructorModel ?? new Instructor();
    }

    /**
     * Lista todas las clases registradas.
     */
    public function index(): void
    {
        Auth::requirePermission('class', 'index');
        $classes = $this->classModel->getAll();
        require __DIR__ . '/../views/classes/index.php';
    }

    /**
     * Muestra el formulario para crear una clase.
     */
    public function create(): void
    {
        Auth::requirePermission('class', 'create');
        $instructors = $this->instructorModel->getActive();
        $errors = [];
        $formData = [
            'name' => '',
            'instructor_id' => '',
            'instructor' => '',
            'schedule_time' => '',
            'schedule_days' => '',
            'capacity' => '',
            'description' => '',
        ];
        require __DIR__ . '/../views/classes/create.php';
    }

    /**
     * Registra una nueva clase (POST + CSRF).
     */
    public function store(): void
    {
        Auth::requirePermission('class', 'store');
        Security::requirePostAndCsrf();

        $instructors = $this->instructorModel->getActive();
        $rawInput = $this->extractFormData();
        [$errors, $sanitized] = $this->validate($rawInput);

        if (empty($errors) && $sanitized !== null) {
            $this->classModel->create($sanitized);
            Security::setFlash('success', 'Clase creada exitosamente.');
            Security::redirect('/index.php?controller=class&action=index');
        }

        $formData = $rawInput;
        require __DIR__ . '/../views/classes/create.php';
    }

    /**
     * Muestra el formulario para editar una clase.
     */
    public function edit(): void
    {
        Auth::requirePermission('class', 'edit');
        $id = Validator::positiveInt($_GET['id'] ?? null);

        if ($id === null) {
            Security::setFlash('error', 'Identificador de clase inválido.');
            Security::redirect('/index.php?controller=class&action=index');
        }

        $class = $this->classModel->getById($id);
        if (!is_array($class)) {
            Security::setFlash('error', 'Clase no encontrada.');
            Security::redirect('/index.php?controller=class&action=index');
        }

        $instructors = $this->instructorModel->getAll();
        $errors = [];
        $formData = [
            'id' => (int) $class['id'],
            'name' => (string) $class['name'],
            'instructor_id' => isset($class['instructor_id']) ? (string) $class['instructor_id'] : '',
            'instructor' => (string) $class['instructor'],
            'schedule_time' => substr((string) $class['schedule_time'], 0, 5),
            'schedule_days' => (string) $class['schedule_days'],
            'capacity' => (string) $class['capacity'],
            'description' => (string) ($class['description'] ?? ''),
        ];
        require __DIR__ . '/../views/classes/edit.php';
    }

    /**
     * Actualiza una clase existente (POST + CSRF).
     */
    public function update(): void
    {
        Auth::requirePermission('class', 'update');
        Security::requirePostAndCsrf();

        $id = Validator::positiveInt($_POST['id'] ?? null);
        if ($id === null) {
            Security::setFlash('error', 'Identificador de clase inválido.');
            Security::redirect('/index.php?controller=class&action=index');
        }

        $existing = $this->classModel->getById($id);
        if (!is_array($existing)) {
            Security::setFlash('error', 'Clase no encontrada.');
            Security::redirect('/index.php?controller=class&action=index');
        }

        $instructors = $this->instructorModel->getAll();
        $rawInput = $this->extractFormData();
        $rawInput['id'] = $id;
        [$errors, $sanitized] = $this->validate($rawInput);

        if (empty($errors) && $sanitized !== null) {
            $this->classModel->update($id, $sanitized);
            Security::setFlash('success', 'Clase actualizada exitosamente.');
            Security::redirect('/index.php?controller=class&action=index');
        }

        $formData = $rawInput;
        require __DIR__ . '/../views/classes/edit.php';
    }

    /**
     * Elimina una clase exclusivamente mediante POST + CSRF.
     */
    public function delete(): void
    {
        Auth::requirePermission('class', 'delete');
        Security::requirePostAndCsrf();

        $id = Validator::positiveInt($_POST['id'] ?? null);
        if ($id === null) {
            Security::setFlash('error', 'Identificador de clase inválido.');
            Security::redirect('/index.php?controller=class&action=index');
        }

        $existing = $this->classModel->getById($id);
        if (!is_array($existing)) {
            Security::setFlash('error', 'Clase no encontrada.');
            Security::redirect('/index.php?controller=class&action=index');
        }

        $this->classModel->delete($id);
        Security::setFlash('success', 'Clase eliminada exitosamente.');
        Security::redirect('/index.php?controller=class&action=index');
    }

    /**
     * Extrae y normaliza los campos del formulario de clases.
     *
     * @return array<string, mixed>
     */
    private function extractFormData(): array
    {
        return [
            'name' => Validator::trimmedString($_POST['name'] ?? ''),
            'instructor_id' => Validator::trimmedString($_POST['instructor_id'] ?? ''),
            'instructor' => Validator::trimmedString($_POST['instructor'] ?? ''),
            'schedule_time' => Validator::trimmedString($_POST['schedule_time'] ?? ''),
            'schedule_days' => Validator::trimmedString($_POST['schedule_days'] ?? ''),
            'capacity' => Validator::trimmedString($_POST['capacity'] ?? ''),
            'description' => Validator::trimmedString($_POST['description'] ?? ''),
        ];
    }

    /**
     * Valida y resuelve la relación con instructores (ADR-003).
     *
     * @param array<string, mixed> $data
     * @return array{0: array<string, string>, 1: ?array{
     *     name: string,
     *     instructor: string,
     *     instructor_id: ?int,
     *     schedule_time: string,
     *     schedule_days: string,
     *     capacity: int,
     *     description: ?string
     * }}
     */
    private function validate(array $data): array
    {
        $errors = [];

        $name = (string) ($data['name'] ?? '');
        if (!Validator::lengthBetween($name, 2, 100)) {
            $errors['name'] = 'El nombre de la clase es requerido (2 a 100 caracteres).';
        }

        $instructorId = null;
        $instructorName = '';
        $rawInstructorId = (string) ($data['instructor_id'] ?? '');
        if ($rawInstructorId === '') {
            $errors['instructor_id'] = 'Debe seleccionar un instructor registrado.';
        } else {
            $parsedId = Validator::positiveInt($rawInstructorId);
            if ($parsedId === null) {
                $errors['instructor_id'] = 'El instructor seleccionado no es válido.';
            } else {
                $instructorRecord = $this->instructorModel->getById($parsedId);
                if (!is_array($instructorRecord)) {
                    $errors['instructor_id'] = 'El instructor seleccionado no existe.';
                } else {
                    $instructorId = $parsedId;
                    $instructorName = (string) $instructorRecord['name'];
                }
            }
        }

        $scheduleTime = (string) ($data['schedule_time'] ?? '');
        if (!Validator::isValidTime($scheduleTime)) {
            $errors['schedule_time'] = 'El horario es requerido (formato HH:MM).';
        }

        $scheduleDays = (string) ($data['schedule_days'] ?? '');
        if (!Validator::lengthBetween($scheduleDays, 3, 50)) {
            $errors['schedule_days'] = 'Los días de la semana son requeridos (3 a 50 caracteres).';
        }

        $capacity = Validator::positiveInt($data['capacity'] ?? null);
        if ($capacity === null || $capacity > 500) {
            $errors['capacity'] = 'La capacidad debe ser un número entero entre 1 y 500.';
        }

        $description = (string) ($data['description'] ?? '');
        if (strlen($description) > 1000) {
            $errors['description'] = 'La descripción no puede superar los 1000 caracteres.';
        }

        if (!empty($errors) || $capacity === null) {
            return [$errors, null];
        }

        return [
            [],
            [
                'name' => $name,
                'instructor' => $instructorName,
                'instructor_id' => $instructorId,
                'schedule_time' => $scheduleTime,
                'schedule_days' => $scheduleDays,
                'capacity' => $capacity,
                'description' => $description,
            ],
        ];
    }
}
