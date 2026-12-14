<?php
/**
 * Controlador de Miembros (SERVIDOR)
 *
 * Flujo Cliente-Servidor:
 * 1. CLIENTE envía petición HTTP → SERVIDOR (este controlador)
 * 2. SERVIDOR valida (es la autoridad, CS-005) → MODELO accede a base de datos
 * 3. SERVIDOR genera respuesta → CLIENTE recibe HTML
 *
 * Toda modificación llega por POST con token CSRF (CS-002); los GET solo leen.
 */

require_once __DIR__ . '/../models/Member.php';
require_once __DIR__ . '/SecureController.php';

class MemberController extends SecureController
{
    public const STATUSES = ['active', 'inactive', 'suspended'];

    private const LIST_URL = '/index.php?controller=member&action=index';

    private $memberModel;

    public function __construct()
    {
        parent::__construct();
        $this->memberModel = new Member();
    }

    /** GET: lista de miembros */
    public function index()
    {
        $members = $this->memberModel->getAll();
        require_once __DIR__ . '/../views/members/index.php';
    }

    /** GET: formulario de creación */
    public function create()
    {
        $errors = [];
        $old = [];
        require_once __DIR__ . '/../views/members/create.php';
    }

    /** POST + CSRF: crea un miembro */
    public function store()
    {
        $this->requireValidPost();
        [$data, $errors] = $this->readMember($_POST, null);
        if (!$errors) {
            $this->memberModel->create($data);
            $this->redirect(self::LIST_URL . '&success=created');
        }
        $old = array_filter($_POST, 'is_scalar');
        require_once __DIR__ . '/../views/members/create.php';
    }

    /** GET: formulario de edición */
    public function edit()
    {
        $member = $this->findMember($_GET['id'] ?? null);
        $errors = [];
        require_once __DIR__ . '/../views/members/edit.php';
    }

    /** POST + CSRF: actualiza un miembro */
    public function update()
    {
        $this->requireValidPost();
        $member = $this->findMember($_POST['id'] ?? null);
        [$data, $errors] = $this->readMember($_POST, $member['id']);
        if (!$errors) {
            $this->memberModel->update($member['id'], $data);
            $this->redirect(self::LIST_URL . '&success=updated');
        }
        // Se devuelve el formulario con lo que escribió el usuario
        $member = array_merge($member, array_intersect_key(array_filter($_POST, 'is_scalar'), $member));
        require_once __DIR__ . '/../views/members/edit.php';
    }

    /** POST + CSRF: elimina un miembro (antes era un GET, que no debe cambiar datos) */
    public function delete()
    {
        $this->requireValidPost();
        $member = $this->findMember($_POST['id'] ?? null);
        $this->memberModel->delete($member['id']);
        $this->redirect(self::LIST_URL . '&success=deleted');
    }

    /**
     * Valida en el SERVIDOR los datos del CLIENTE (función estática para probarla sin base).
     *
     * @return array{0: array|null, 1: array} datos limpios y errores
     */
    public static function validateMember(array $input, $isUpdate)
    {
        $errors = [];
        if (!self::isText($input['name'] ?? null, 100)) {
            $errors['name'] = 'El nombre es requerido (máximo 100 caracteres)';
        }
        $email = is_string($input['email'] ?? null) ? trim($input['email']) : '';
        if ($email === '') {
            $errors['email'] = 'El email es requerido';
        } elseif (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'El email no es válido';
        }
        $phone = self::optionalText($input['phone'] ?? null, 20);
        if ($phone === false || ($phone !== null && preg_match('/^[0-9+()\s-]{7,20}$/', $phone) !== 1)) {
            $errors['phone'] = 'El teléfono solo admite números, espacios, +, - y paréntesis (7 a 20)';
        }
        if (!self::isDate($input['registration_date'] ?? null)) {
            $errors['registration_date'] = 'La fecha de inscripción no es válida';
        }
        $status = 'active';
        if ($isUpdate) {
            $status = $input['status'] ?? null;
            if (!in_array($status, self::STATUSES, true)) {
                $errors['status'] = 'Seleccione un estado válido';
            }
        }
        if ($errors) {
            return [null, $errors];
        }
        return [[
            'name' => trim($input['name']),
            'email' => $email,
            'phone' => $phone,
            'registration_date' => $input['registration_date'],
            'status' => $status,
        ], []];
    }

    private function readMember(array $input, $excludeId)
    {
        [$data, $errors] = self::validateMember($input, $excludeId !== null);
        if (!$errors && $this->memberModel->emailExists($data['email'], $excludeId)) {
            $errors['email'] = 'El email ya está registrado';
            $data = null;
        }
        return [$data, $errors];
    }

    private function findMember($id)
    {
        $id = self::toInt($id, 1, self::MAX_ID);
        $member = $id === null ? false : $this->memberModel->getById($id);
        if (!$member) {
            $this->redirect(self::LIST_URL . '&error=not_found');
        }
        return $member;
    }
}
