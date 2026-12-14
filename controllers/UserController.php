<?php
// SERVIDOR: Controlador UserController - Gestiona CRUD y filtrado de usuarios

class UserController
{
    private User $userModel;
    private Role $roleModel;

    public function __construct()
    {
        $this->userModel = new User();
        $this->roleModel = new Role();
    }

    /**
     * SERVIDOR: Calcula la longitud de cadena sin requerir ext-mbstring.
     */
    private function stringLength(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }

    /**
     * SERVIDOR: Lista usuarios con filtros de búsqueda, rol y estado.
     */
    public function index(): void
    {
        $filters = [
            'search' => trim((string) ($_GET['search'] ?? '')),
            'role_id' => (int) ($_GET['role_id'] ?? 0),
            'status' => trim((string) ($_GET['status'] ?? '')),
        ];

        $hasActiveFilters = $filters['search'] !== '' || $filters['role_id'] > 0 || $filters['status'] !== '';
        $users = $this->userModel->getAll($filters);
        $roles = $this->roleModel->getAll();
        $currentUser = Auth::currentUser();

        require_once __DIR__ . '/../views/users/index.php';
    }

    /**
     * SERVIDOR: Muestra el formulario para crear un nuevo usuario.
     */
    public function create(): void
    {
        $roles = $this->roleModel->getActive();
        $errors = [];
        $old = [
            'name' => '',
            'email' => '',
            'role_id' => '',
            'status' => 'active',
        ];

        require_once __DIR__ . '/../views/users/create.php';
    }

    /**
     * SERVIDOR: Valida y persiste un nuevo usuario en PostgreSQL.
     */
    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /index.php?controller=user&action=create');
            exit;
        }

        $input = $this->extractFormInput();
        $errors = $this->validateUserInput($input, false, null, null);

        if (!empty($errors)) {
            $roles = $this->roleModel->getActive();
            $old = $this->buildOldInput($input);
            require_once __DIR__ . '/../views/users/create.php';
            return;
        }

        $this->userModel->create([
            'name' => $input['name'],
            'email' => $input['email'],
            'role_id' => $input['role_id'],
            'status' => $input['status'],
            'password_hash' => password_hash($input['secret'], PASSWORD_BCRYPT),
        ]);

        header('Location: /index.php?controller=user&action=index&success=created');
        exit;
    }

    /**
     * SERVIDOR: Muestra el formulario de edición de un usuario existente.
     */
    public function edit(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $user = $this->userModel->getById($id);

        if ($user === null) {
            header('Location: /index.php?controller=user&action=index&error=not_found');
            exit;
        }

        $roles = $this->getSelectableRoles((int) $user['role_id']);
        $errors = [];
        $old = [
            'name' => (string) $user['name'],
            'email' => (string) $user['email'],
            'role_id' => (string) $user['role_id'],
            'status' => (string) $user['status'],
        ];

        require_once __DIR__ . '/../views/users/edit.php';
    }

    /**
     * SERVIDOR: Valida y actualiza un usuario aplicando reglas de seguridad RBAC.
     */
    public function update(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /index.php?controller=user&action=index');
            exit;
        }

        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $user = $this->userModel->getById($id);

        if ($user === null) {
            header('Location: /index.php?controller=user&action=index&error=not_found');
            exit;
        }

        $input = $this->extractFormInput();
        $errors = $this->validateUserInput($input, true, $id, $user);

        if (!empty($errors)) {
            $roles = $this->getSelectableRoles((int) $user['role_id']);
            $old = $this->buildOldInput($input);
            require_once __DIR__ . '/../views/users/edit.php';
            return;
        }

        $payload = [
            'name' => $input['name'],
            'email' => $input['email'],
            'role_id' => $input['role_id'],
            'status' => $input['status'],
        ];

        if ($input['secret'] !== '') {
            $payload['password_hash'] = password_hash($input['secret'], PASSWORD_BCRYPT);
        }

        $this->userModel->update($id, $payload);

        header('Location: /index.php?controller=user&action=index&success=updated');
        exit;
    }

    /**
     * SERVIDOR: Elimina un usuario protegiendo la cuenta activa y al último Administrador.
     */
    public function delete(): void
    {
        $id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
        $user = $this->userModel->getById($id);

        if ($user === null) {
            header('Location: /index.php?controller=user&action=index&error=not_found');
            exit;
        }

        $currentUser = Auth::currentUser();
        if ($currentUser !== null && (int) $currentUser['id'] === $id) {
            header('Location: /index.php?controller=user&action=index&error=cannot_delete_self');
            exit;
        }

        if ($this->isActiveAdminUser($user) && $this->userModel->countActiveAdmins($id) === 0) {
            header('Location: /index.php?controller=user&action=index&error=last_admin_protected');
            exit;
        }

        if ($this->userModel->delete($id)) {
            header('Location: /index.php?controller=user&action=index&success=deleted');
        } else {
            header('Location: /index.php?controller=user&action=index&error=delete_failed');
        }
        exit;
    }

    /**
     * SERVIDOR: Extrae y normaliza los campos enviados desde el formulario del CLIENTE.
     *
     * @return array<string, mixed>
     */
    private function extractFormInput(): array
    {
        return [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'role_id' => (int) ($_POST['role_id'] ?? 0),
            'status' => (string) ($_POST['status'] ?? 'active'),
            'secret' => (string) ($_POST['password'] ?? ''),
            'secret_confirm' => (string) ($_POST['password_confirmation'] ?? ''),
        ];
    }

    /**
     * SERVIDOR: Construye datos para repoblar el formulario sin incluir contraseñas.
     *
     * @param array<string, mixed> $input
     * @return array<string, string>
     */
    private function buildOldInput(array $input): array
    {
        return [
            'name' => (string) $input['name'],
            'email' => (string) $input['email'],
            'role_id' => (string) $input['role_id'],
            'status' => (string) $input['status'],
        ];
    }

    /**
     * SERVIDOR: Valida entradas de usuario y reglas de integridad RBAC.
     *
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $existingUser
     * @return array<string, string>
     */
    private function validateUserInput(
        array $input,
        bool $isEdit,
        ?int $userId,
        ?array $existingUser
    ): array {
        $errors = [];

        $nameLen = $this->stringLength((string) $input['name']);
        if ($input['name'] === '') {
            $errors['name'] = 'El nombre completo es obligatorio';
        } elseif ($nameLen < 2 || $nameLen > 100) {
            $errors['name'] = 'El nombre debe tener entre 2 y 100 caracteres';
        }

        if ($input['email'] === '') {
            $errors['email'] = 'El correo electrónico es obligatorio';
        } elseif (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'El correo electrónico no tiene un formato válido';
        } elseif ($this->stringLength((string) $input['email']) > 120) {
            $errors['email'] = 'El correo no puede superar los 120 caracteres';
        } elseif ($this->userModel->emailExists((string) $input['email'], $userId)) {
            $errors['email'] = 'Ya existe un usuario registrado con este correo electrónico';
        }

        $targetRole = $this->roleModel->getById((int) $input['role_id']);
        if ($targetRole === null) {
            $errors['role_id'] = 'Seleccione un rol válido';
        } elseif (
            ($targetRole['status'] ?? '') !== 'active'
            && (!$isEdit || $existingUser === null || (int) $targetRole['id'] !== (int) $existingUser['role_id'])
        ) {
            $errors['role_id'] = 'No se puede asignar un rol inactivo a un usuario';
        }

        if (!array_key_exists((string) $input['status'], User::STATUSES)) {
            $errors['status'] = 'Seleccione un estado válido';
        }

        if (!$isEdit || $input['secret'] !== '' || $input['secret_confirm'] !== '') {
            if ($this->stringLength((string) $input['secret']) < 8) {
                $errors['password'] = 'La contraseña debe tener al menos 8 caracteres';
            } elseif ($input['secret'] !== $input['secret_confirm']) {
                $errors['password_confirmation'] = 'Las contraseñas no coinciden';
            }
        }

        if ($isEdit && $existingUser !== null && $userId !== null) {
            $currentUser = Auth::currentUser();
            if ($currentUser !== null && (int) $currentUser['id'] === $userId && $input['status'] !== 'active') {
                $errors['status'] = 'No puede desactivar su propia cuenta mientras tenga la sesión abierta';
            }

            if ($this->isActiveAdminUser($existingUser)) {
                $keepsActiveStatus = ($input['status'] === 'active');
                $keepsAdminRole = ($targetRole !== null && Role::isAdminRole($targetRole));

                if ((!$keepsActiveStatus || !$keepsAdminRole) && $this->userModel->countActiveAdmins($userId) === 0) {
                    $field = !$keepsActiveStatus ? 'status' : 'role_id';
                    if (!isset($errors[$field])) {
                        $errors[$field] = 'Debe existir al menos un usuario Administrador activo en el sistema';
                    }
                }
            }
        }

        return $errors;
    }

    /**
     * SERVIDOR: Verifica si un usuario tiene rol Administrador activo y estado activo.
     *
     * @param array<string, mixed> $user
     */
    private function isActiveAdminUser(array $user): bool
    {
        return ($user['status'] ?? '') === 'active'
            && ($user['role_status'] ?? 'active') === 'active'
            && Role::isAdminRole(['name' => $user['role_name'] ?? '']);
    }

    /**
     * SERVIDOR: Obtiene roles activos más el rol actual si estuviera inactivo.
     *
     * @return array<int, array<string, mixed>>
     */
    private function getSelectableRoles(int $currentRoleId): array
    {
        $roles = $this->roleModel->getActive();
        foreach ($roles as $role) {
            if ((int) $role['id'] === $currentRoleId) {
                return $roles;
            }
        }

        $currentRole = $this->roleModel->getById($currentRoleId);
        if ($currentRole !== null) {
            $roles[] = $currentRole;
        }

        return $roles;
    }
}
