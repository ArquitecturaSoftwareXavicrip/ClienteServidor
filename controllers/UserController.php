<?php

/**
 * Controlador de Usuarios (SERVIDOR): administración de usuarios, roles y bitácora de accesos.
 * Solo el rol administrador llega aquí (lo valida el router con Permissions).
 */

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../config/Permissions.php';
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/SecureController.php';

class UserController extends SecureController
{
    private const LIST_URL = '/index.php?controller=user&action=index';

    private $userModel;

    public function __construct()
    {
        parent::__construct();
        $this->userModel = new User();
    }

    public function index()
    {
        $users = $this->userModel->getAll();
        $logs = $this->userModel->getAccessLog();
        require_once __DIR__ . '/../views/users/index.php';
    }

    public function create()
    {
        $this->showForm(null, ['role' => 'recepcion', 'active' => true], []);
    }

    public function store()
    {
        $this->requireValidPost();
        [$data, $errors] = self::readUser($_POST, true);
        if (!$errors) {
            try {
                $this->userModel->create($data);
                $this->redirect(self::LIST_URL . '&success=created');
            } catch (DomainException $e) {
                $errors['username'] = $e->getMessage();
            }
        }
        $this->showForm(null, $_POST, $errors);
    }

    public function edit()
    {
        $user = $this->findUser($_GET['id'] ?? null);
        $this->showForm($user, $user, []);
    }

    public function update()
    {
        $this->requireValidPost();
        $user = $this->findUser($_POST['id'] ?? null);
        [$data, $errors] = self::readUser($_POST, false);
        if (!$errors && (int) $user['id'] === (int) self::user()['id'] && (!$data['active'] || $data['role'] !== 'admin')) {
            $errors['role'] = 'No puede quitarse el rol de administrador ni desactivarse a sí mismo';
        }
        if (!$errors) {
            try {
                $this->userModel->update($user['id'], $data);
                $this->redirect(self::LIST_URL . '&success=updated');
            } catch (DomainException $e) {
                $errors['role'] = $e->getMessage();
            }
        }
        $this->showForm($user, $_POST + ['username' => $user['username']], $errors);
    }

    /**
     * Lee y valida el formulario. Al crear, la contraseña es obligatoria; al editar, es opcional
     * (si viene, el usuario deberá cambiarla en su próximo ingreso).
     */
    public static function readUser(array $input, $isNew)
    {
        $errors = [];
        $username = is_string($input['username'] ?? null) ? trim($input['username']) : '';
        if ($isNew && preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username) !== 1) {
            $errors['username'] = 'Usuario de 3 a 50 caracteres: letras, números, punto, guion o guion bajo';
        }
        if (!self::isText($input['full_name'] ?? null, 100)) {
            $errors['full_name'] = 'El nombre completo es requerido (máximo 100 caracteres)';
        }
        if (!is_string($input['role'] ?? null) || !isset(Permissions::ROLES[$input['role']])) {
            $errors['role'] = 'Seleccione un rol válido';
        }
        $password = is_string($input['password'] ?? null) ? $input['password'] : '';
        if ($isNew || $password !== '') {
            $error = AuthController::passwordError($password);
            if ($error !== null) {
                $errors['password'] = $error;
            }
        }
        if ($errors) {
            return [null, $errors];
        }
        return [[
            'username' => $username,
            'full_name' => trim($input['full_name']),
            'role' => $input['role'],
            'active' => $isNew ? true : !empty($input['active']),
            'password' => $password,
        ], []];
    }

    private function findUser($id)
    {
        $id = self::toInt($id, 1, self::MAX_ID);
        $user = $id === null ? false : $this->userModel->getById($id);
        if (!$user) {
            $this->redirect(self::LIST_URL . '&error=not_found');
        }
        return $user;
    }

    private function showForm($user, array $old, array $errors)
    {
        $old = array_filter($old, 'is_scalar');
        require_once __DIR__ . '/../views/users/form.php';
    }
}
