<?php
// SERVIDOR: Controlador RoleController - Gestiona roles y permisos por módulo

class RoleController
{
    private Role $roleModel;

    public function __construct()
    {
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
     * SERVIDOR: Lista todos los roles registrados con su matriz de módulos permitidos.
     */
    public function index(): void
    {
        $roles = $this->roleModel->getAll();
        $availableModules = Role::AVAILABLE_MODULES;

        require_once __DIR__ . '/../views/roles/index.php';
    }

    /**
     * SERVIDOR: Muestra el formulario de creación de un nuevo rol.
     */
    public function create(): void
    {
        $availableModules = Role::AVAILABLE_MODULES;
        $errors = [];
        $old = [
            'name' => '',
            'description' => '',
            'status' => 'active',
            'permissions' => [],
        ];

        require_once __DIR__ . '/../views/roles/create.php';
    }

    /**
     * SERVIDOR: Valida y guarda un nuevo rol en PostgreSQL.
     */
    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /index.php?controller=role&action=create');
            exit;
        }

        $input = $this->extractFormInput();
        $errors = $this->validateRoleInput($input, null);

        if (!empty($errors)) {
            $availableModules = Role::AVAILABLE_MODULES;
            $old = $input;
            require_once __DIR__ . '/../views/roles/create.php';
            return;
        }

        $this->roleModel->create([
            'name' => $input['name'],
            'description' => $input['description'],
            'status' => $input['status'],
            'permissions' => Role::formatPermissions($input['permissions']),
        ]);

        header('Location: /index.php?controller=role&action=index&success=created');
        exit;
    }

    /**
     * SERVIDOR: Muestra el formulario de edición para un rol existente.
     */
    public function edit(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $role = $this->roleModel->getById($id);

        if ($role === null) {
            header('Location: /index.php?controller=role&action=index&error=not_found');
            exit;
        }

        $availableModules = Role::AVAILABLE_MODULES;
        $isAdminRole = Role::isAdminRole($role);
        $errors = [];
        $old = [
            'name' => (string) $role['name'],
            'description' => (string) ($role['description'] ?? ''),
            'status' => (string) $role['status'],
            'permissions' => Role::parsePermissions((string) $role['permissions']),
        ];

        require_once __DIR__ . '/../views/roles/edit.php';
    }

    /**
     * SERVIDOR: Valida y actualiza un rol protegiendo la integridad del rol Administrador.
     */
    public function update(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /index.php?controller=role&action=index');
            exit;
        }

        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $role = $this->roleModel->getById($id);

        if ($role === null) {
            header('Location: /index.php?controller=role&action=index&error=not_found');
            exit;
        }

        $isAdminRole = Role::isAdminRole($role);
        $input = $this->extractFormInput();

        if ($isAdminRole) {
            $input['name'] = Role::ADMIN_ROLE_NAME;
        }

        $errors = $this->validateRoleInput($input, $role);

        if (!empty($errors)) {
            $availableModules = Role::AVAILABLE_MODULES;
            $old = $input;
            if ($isAdminRole) {
                $old['permissions'] = array_keys(Role::AVAILABLE_MODULES);
            }
            require_once __DIR__ . '/../views/roles/edit.php';
            return;
        }

        $permissionsString = $isAdminRole ? '*' : Role::formatPermissions($input['permissions']);

        $this->roleModel->update($id, [
            'name' => $input['name'],
            'description' => $input['description'],
            'status' => $input['status'],
            'permissions' => $permissionsString,
        ]);

        header('Location: /index.php?controller=role&action=index&success=updated');
        exit;
    }

    /**
     * SERVIDOR: Elimina un rol si no es Administrador ni posee usuarios asignados.
     */
    public function delete(): void
    {
        $id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
        $role = $this->roleModel->getById($id);

        if ($role === null) {
            header('Location: /index.php?controller=role&action=index&error=not_found');
            exit;
        }

        if (Role::isAdminRole($role)) {
            header('Location: /index.php?controller=role&action=index&error=admin_role_protected');
            exit;
        }

        if ($this->roleModel->hasUsers($id)) {
            header('Location: /index.php?controller=role&action=index&error=role_has_users');
            exit;
        }

        if ($this->roleModel->delete($id)) {
            header('Location: /index.php?controller=role&action=index&success=deleted');
        } else {
            header('Location: /index.php?controller=role&action=index&error=delete_failed');
        }
        exit;
    }

    /**
     * SERVIDOR: Extrae los datos del formulario de rol enviados por el CLIENTE.
     *
     * @return array<string, mixed>
     */
    private function extractFormInput(): array
    {
        $rawPermissions = $_POST['permissions'] ?? [];
        if (!is_array($rawPermissions)) {
            $rawPermissions = [];
        }

        $validKeys = array_keys(Role::AVAILABLE_MODULES);
        $cleanPermissions = [];
        foreach ($rawPermissions as $moduleKey) {
            $key = trim((string) $moduleKey);
            if (in_array($key, $validKeys, true) && !in_array($key, $cleanPermissions, true)) {
                $cleanPermissions[] = $key;
            }
        }

        return [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'status' => (string) ($_POST['status'] ?? 'active'),
            'permissions' => $cleanPermissions,
        ];
    }

    /**
     * SERVIDOR: Valida nombre, descripción, estado y permisos del rol.
     *
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $existingRole
     * @return array<string, string>
     */
    private function validateRoleInput(array $input, ?array $existingRole): array
    {
        $errors = [];
        $excludeId = $existingRole !== null ? (int) $existingRole['id'] : null;
        $isAdminRole = $existingRole !== null && Role::isAdminRole($existingRole);

        $nameLen = $this->stringLength((string) $input['name']);
        if ($input['name'] === '') {
            $errors['name'] = 'El nombre del rol es obligatorio';
        } elseif ($nameLen < 2 || $nameLen > 80) {
            $errors['name'] = 'El nombre del rol debe tener entre 2 y 80 caracteres';
        } elseif ($this->roleModel->nameExists((string) $input['name'], $excludeId)) {
            $errors['name'] = 'Ya existe un rol registrado con ese nombre';
        }

        if ($this->stringLength((string) $input['description']) > 500) {
            $errors['description'] = 'La descripción no puede superar los 500 caracteres';
        }

        if (!array_key_exists((string) $input['status'], Role::STATUSES)) {
            $errors['status'] = 'Seleccione un estado válido';
        } elseif ($isAdminRole && $input['status'] !== 'active') {
            $errors['status'] = 'El rol Administrador del sistema no puede desactivarse';
        }

        if (!$isAdminRole && $input['status'] === 'active' && empty($input['permissions'])) {
            $errors['permissions'] = 'Seleccione al menos un módulo permitido para este rol';
        }

        return $errors;
    }
}
