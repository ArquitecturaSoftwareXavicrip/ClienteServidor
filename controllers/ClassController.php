<?php
/**
 * Controlador de Clases (SERVIDOR)
 *
 * Valida en el SERVIDOR los datos que envía el CLIENTE (CS-005) y solo acepta
 * modificaciones por POST con token CSRF (CS-002); los GET solo leen.
 */

require_once __DIR__ . '/../models/Class.php';
require_once __DIR__ . '/SecureController.php';

class ClassController extends SecureController
{
    private const LIST_URL = '/index.php?controller=class&action=index';

    private $classModel;

    public function __construct()
    {
        parent::__construct();
        $this->classModel = new ClassModel();
    }

    /** GET: lista de clases */
    public function index()
    {
        $classes = $this->classModel->getAll();
        require_once __DIR__ . '/../views/classes/index.php';
    }

    /** GET: formulario de creación */
    public function create()
    {
        $errors = [];
        $old = [];
        require_once __DIR__ . '/../views/classes/create.php';
    }

    /** POST + CSRF: crea una clase */
    public function store()
    {
        $this->requireValidPost();
        [$data, $errors] = self::validateClass($_POST);
        if (!$errors) {
            $this->classModel->create($data);
            $this->redirect(self::LIST_URL . '&success=created');
        }
        $old = array_filter($_POST, 'is_scalar');
        require_once __DIR__ . '/../views/classes/create.php';
    }

    /** GET: formulario de edición */
    public function edit()
    {
        $class = $this->findClass($_GET['id'] ?? null);
        $errors = [];
        require_once __DIR__ . '/../views/classes/edit.php';
    }

    /** POST + CSRF: actualiza una clase */
    public function update()
    {
        $this->requireValidPost();
        $class = $this->findClass($_POST['id'] ?? null);
        [$data, $errors] = self::validateClass($_POST);
        if (!$errors) {
            $this->classModel->update($class['id'], $data);
            $this->redirect(self::LIST_URL . '&success=updated');
        }
        $class = array_merge($class, array_intersect_key(array_filter($_POST, 'is_scalar'), $class));
        if (!self::isTime($class['schedule_time'] ?? null)) {
            $class['schedule_time'] = '00:00';
        }
        require_once __DIR__ . '/../views/classes/edit.php';
    }

    /** POST + CSRF: elimina una clase (antes era un GET) */
    public function delete()
    {
        $this->requireValidPost();
        $class = $this->findClass($_POST['id'] ?? null);
        $this->classModel->delete($class['id']);
        $this->redirect(self::LIST_URL . '&success=deleted');
    }

    /** Hora HH:MM o HH:MM:SS válida */
    public static function isTime($value)
    {
        return is_string($value) && preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $value) === 1;
    }

    /**
     * Valida en el SERVIDOR los datos del CLIENTE (estática para probarla sin base).
     *
     * @return array{0: array|null, 1: array}
     */
    public static function validateClass(array $input)
    {
        $errors = [];
        if (!self::isText($input['name'] ?? null, 100)) {
            $errors['name'] = 'El nombre de la clase es requerido (máximo 100 caracteres)';
        }
        if (!self::isText($input['instructor'] ?? null, 100)) {
            $errors['instructor'] = 'El instructor es requerido (máximo 100 caracteres)';
        }
        if (!self::isTime($input['schedule_time'] ?? null)) {
            $errors['schedule_time'] = 'El horario no es válido (HH:MM)';
        }
        if (!self::isText($input['schedule_days'] ?? null, 50)) {
            $errors['schedule_days'] = 'Los días de la semana son requeridos (máximo 50 caracteres)';
        }
        $capacity = self::toInt($input['capacity'] ?? null, 1, 500);
        if ($capacity === null) {
            $errors['capacity'] = 'La capacidad debe ser un número entre 1 y 500';
        }
        $description = self::optionalText($input['description'] ?? null, 1000);
        if ($description === false) {
            $errors['description'] = 'La descripción admite hasta 1000 caracteres';
        }
        if ($errors) {
            return [null, $errors];
        }
        return [[
            'name' => trim($input['name']),
            'instructor' => trim($input['instructor']),
            'schedule_time' => $input['schedule_time'],
            'schedule_days' => trim($input['schedule_days']),
            'capacity' => $capacity,
            'description' => $description,
        ], []];
    }

    private function findClass($id)
    {
        $id = self::toInt($id, 1, self::MAX_ID);
        $class = $id === null ? false : $this->classModel->getById($id);
        if (!$class) {
            $this->redirect(self::LIST_URL . '&error=not_found');
        }
        return $class;
    }
}
