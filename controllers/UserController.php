<?php

declare(strict_types=1);

/**
 * Controlador de Gestión de Usuarios y Roles (exclusivo rol admin).
 */
class UserController
{
    private User $userModel;

    public function __construct(?User $userModel = null)
    {
        $this->userModel = $userModel ?? new User();
    }

    /**
     * Lista todos los usuarios del sistema.
     */
    public function index(): void
    {
        Auth::requirePermission('user', 'index');
        $users = $this->userModel->getAll();
        require __DIR__ . '/../views/users/index.php';
    }

    /**
     * Muestra el formulario para crear un usuario.
     */
    public function create(): void
    {
        Auth::requirePermission('user', 'create');
        $errors = [];
        $formData = [
            'full_name' => '',
            'email' => '',
            'role' => Permissions::ROLE_EMPLOYEE,
            'status' => 'active',
        ];
        require __DIR__ . '/../views/users/create.php';
    }

    /**
     * Crea un usuario validando datos, rol y contraseña.
     */
    public function store(): void
    {
        Auth::requirePermission('user', 'store');
        Security::requirePostAndCsrf();

        $formData = [
            'full_name' => Validator::trimmedString($_POST['full_name'] ?? ''),
            'email' => strtolower(Validator::trimmedString($_POST['email'] ?? '')),
            'role' => Validator::trimmedString($_POST['role'] ?? ''),
            'status' => Validator::trimmedString($_POST['status'] ?? 'active'),
            'password' => isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '',
        ];

        $errors = $this->validate($formData, null, true);

        if (empty($errors)) {
            $this->userModel->create($formData);
            Security::setFlash('success', 'Usuario creado correctamente.');
            Security::redirect('/index.php?controller=user&action=index');
        }

        unset($formData['password']);
        require __DIR__ . '/../views/users/create.php';
    }

    /**
     * Muestra el formulario para editar un usuario existente.
     */
    public function edit(): void
    {
        Auth::requirePermission('user', 'edit');
        $id = Validator::positiveInt($_GET['id'] ?? null);

        if ($id === null) {
            Security::setFlash('error', 'Identificador de usuario inválido.');
            Security::redirect('/index.php?controller=user&action=index');
        }

        $user = $this->userModel->getById($id);
        if (!is_array($user)) {
            Security::setFlash('error', 'Usuario no encontrado.');
            Security::redirect('/index.php?controller=user&action=index');
        }

        $errors = [];
        $formData = [
            'id' => (int) $user['id'],
            'full_name' => (string) $user['full_name'],
            'email' => (string) $user['email'],
            'role' => (string) $user['role'],
            'status' => (string) $user['status'],
        ];
        require __DIR__ . '/../views/users/edit.php';
    }

    /**
     * Actualiza un usuario y opcionalmente su contraseña.
     */
    public function update(): void
    {
        Auth::requirePermission('user', 'update');
        Security::requirePostAndCsrf();

        $id = Validator::positiveInt($_POST['id'] ?? null);
        if ($id === null) {
            Security::setFlash('error', 'Identificador de usuario inválido.');
            Security::redirect('/index.php?controller=user&action=index');
        }

        $existing = $this->userModel->getById($id);
        if (!is_array($existing)) {
            Security::setFlash('error', 'Usuario no encontrado.');
            Security::redirect('/index.php?controller=user&action=index');
        }

        $formData = [
            'id' => $id,
            'full_name' => Validator::trimmedString($_POST['full_name'] ?? ''),
            'email' => strtolower(Validator::trimmedString($_POST['email'] ?? '')),
            'role' => Validator::trimmedString($_POST['role'] ?? ''),
            'status' => Validator::trimmedString($_POST['status'] ?? 'active'),
            'password' => isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '',
        ];

        $errors = $this->validate($formData, $id, false);

        $wasActiveAdmin = ($existing['role'] === Permissions::ROLE_ADMIN && $existing['status'] === 'active');
        $remainsActiveAdmin = ($formData['role'] === Permissions::ROLE_ADMIN && $formData['status'] === 'active');
        if ($wasActiveAdmin && !$remainsActiveAdmin && $this->userModel->countActiveAdmins() <= 1) {
            $errors['role'] = 'No se puede degradar ni desactivar al último administrador activo.';
        }

        if (empty($errors)) {
            $this->userModel->update($id, $formData);
            Security::setFlash('success', 'Usuario actualizado correctamente.');
            Security::redirect('/index.php?controller=user&action=index');
        }

        unset($formData['password']);
        require __DIR__ . '/../views/users/edit.php';
    }

    /**
     * Activa o desactiva un usuario mediante POST + CSRF.
     */
    public function toggleStatus(): void
    {
        Auth::requirePermission('user', 'toggleStatus');
        Security::requirePostAndCsrf();

        $id = Validator::positiveInt($_POST['id'] ?? null);
        if ($id === null) {
            Security::setFlash('error', 'Identificador de usuario inválido.');
            Security::redirect('/index.php?controller=user&action=index');
        }

        $existing = $this->userModel->getById($id);
        if (!is_array($existing)) {
            Security::setFlash('error', 'Usuario no encontrado.');
            Security::redirect('/index.php?controller=user&action=index');
        }

        $newStatus = $existing['status'] === 'active' ? 'inactive' : 'active';

        if ($newStatus === 'inactive' && Auth::id() === $id) {
            Security::setFlash('error', 'No puedes desactivar tu propia cuenta mientras tienes sesión activa.');
            Security::redirect('/index.php?controller=user&action=index');
        }

        if (
            $newStatus === 'inactive'
            && $existing['role'] === Permissions::ROLE_ADMIN
            && $this->userModel->countActiveAdmins() <= 1
        ) {
            Security::setFlash('error', 'Debe existir al menos un administrador activo en el sistema.');
            Security::redirect('/index.php?controller=user&action=index');
        }

        $this->userModel->updateStatus($id, $newStatus);
        Security::setFlash(
            'success',
            $newStatus === 'active' ? 'Usuario activado correctamente.' : 'Usuario desactivado correctamente.'
        );
        Security::redirect('/index.php?controller=user&action=index');
    }

    /**
     * Valida los datos de un usuario en el servidor.
     *
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    private function validate(array $data, ?int $excludeId, bool $requirePassword): array
    {
        $errors = [];

        $fullName = (string) ($data['full_name'] ?? '');
        if (!Validator::lengthBetween($fullName, 2, 100)) {
            $errors['full_name'] = 'El nombre completo es obligatorio (2 a 100 caracteres).';
        }

        $email = (string) ($data['email'] ?? '');
        if (!Validator::isValidEmail($email, 120)) {
            $errors['email'] = 'Ingresa un correo electrónico válido.';
        } elseif ($this->userModel->emailExists($email, $excludeId)) {
            $errors['email'] = 'El correo electrónico ya está registrado.';
        }

        $role = (string) ($data['role'] ?? '');
        if (!Permissions::isValidRole($role)) {
            $errors['role'] = 'Selecciona un rol válido (admin, employee o instructor).';
        }

        $status = (string) ($data['status'] ?? '');
        if (!Validator::inWhitelist($status, ['active', 'inactive'])) {
            $errors['status'] = 'Selecciona un estado válido.';
        }

        $password = (string) ($data['password'] ?? '');
        if ($requirePassword || $password !== '') {
            if (!Validator::isStrongPassword($password)) {
                $errors['password'] = 'La contraseña debe tener al menos 8 caracteres, incluyendo letras y números.';
            }
        }

        return $errors;
    }
}
