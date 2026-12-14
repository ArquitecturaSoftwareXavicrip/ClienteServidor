<?php

declare(strict_types=1);

/**
 * Controlador de Miembros (MVC + SSR con seguridad RBAC, CSRF y validación estricta).
 */
class MemberController
{
    private Member $memberModel;

    public function __construct(?Member $memberModel = null)
    {
        $this->memberModel = $memberModel ?? new Member();
    }

    /**
     * Lista todos los miembros registrados.
     */
    public function index(): void
    {
        Auth::requirePermission('member', 'index');
        $members = $this->memberModel->getAll();
        require __DIR__ . '/../views/members/index.php';
    }

    /**
     * Muestra el formulario para registrar un nuevo miembro.
     */
    public function create(): void
    {
        Auth::requirePermission('member', 'create');
        $errors = [];
        $formData = [
            'name' => '',
            'email' => '',
            'phone' => '',
            'registration_date' => date('Y-m-d'),
        ];
        require __DIR__ . '/../views/members/create.php';
    }

    /**
     * Procesa el registro de un miembro (POST + CSRF).
     */
    public function store(): void
    {
        Auth::requirePermission('member', 'store');
        Security::requirePostAndCsrf();

        $formData = [
            'name' => Validator::trimmedString($_POST['name'] ?? ''),
            'email' => strtolower(Validator::trimmedString($_POST['email'] ?? '')),
            'phone' => Validator::trimmedString($_POST['phone'] ?? ''),
            'registration_date' => Validator::trimmedString($_POST['registration_date'] ?? ''),
        ];

        $errors = $this->validate($formData, null, false);

        if (empty($errors)) {
            $this->memberModel->create($formData);
            Security::setFlash('success', 'Miembro creado exitosamente.');
            Security::redirect('/index.php?controller=member&action=index');
        }

        require __DIR__ . '/../views/members/create.php';
    }

    /**
     * Muestra el formulario de edición de un miembro.
     */
    public function edit(): void
    {
        Auth::requirePermission('member', 'edit');
        $id = Validator::positiveInt($_GET['id'] ?? null);

        if ($id === null) {
            Security::setFlash('error', 'Identificador de miembro inválido.');
            Security::redirect('/index.php?controller=member&action=index');
        }

        $member = $this->memberModel->getById($id);
        if (!is_array($member)) {
            Security::setFlash('error', 'Miembro no encontrado.');
            Security::redirect('/index.php?controller=member&action=index');
        }

        $errors = [];
        $formData = [
            'id' => (int) $member['id'],
            'name' => (string) $member['name'],
            'email' => (string) $member['email'],
            'phone' => (string) ($member['phone'] ?? ''),
            'registration_date' => (string) $member['registration_date'],
            'status' => (string) ($member['status'] ?? 'active'),
        ];
        require __DIR__ . '/../views/members/edit.php';
    }

    /**
     * Actualiza los datos de un miembro (POST + CSRF).
     */
    public function update(): void
    {
        Auth::requirePermission('member', 'update');
        Security::requirePostAndCsrf();

        $id = Validator::positiveInt($_POST['id'] ?? null);
        if ($id === null) {
            Security::setFlash('error', 'Identificador de miembro inválido.');
            Security::redirect('/index.php?controller=member&action=index');
        }

        $existing = $this->memberModel->getById($id);
        if (!is_array($existing)) {
            Security::setFlash('error', 'Miembro no encontrado.');
            Security::redirect('/index.php?controller=member&action=index');
        }

        $formData = [
            'id' => $id,
            'name' => Validator::trimmedString($_POST['name'] ?? ''),
            'email' => strtolower(Validator::trimmedString($_POST['email'] ?? '')),
            'phone' => Validator::trimmedString($_POST['phone'] ?? ''),
            'registration_date' => Validator::trimmedString($_POST['registration_date'] ?? ''),
            'status' => Validator::trimmedString($_POST['status'] ?? ''),
        ];

        $errors = $this->validate($formData, $id, true);

        if (empty($errors)) {
            $this->memberModel->update($id, $formData);
            Security::setFlash('success', 'Miembro actualizado exitosamente.');
            Security::redirect('/index.php?controller=member&action=index');
        }

        require __DIR__ . '/../views/members/edit.php';
    }

    /**
     * Elimina un miembro exclusivamente mediante POST + CSRF.
     */
    public function delete(): void
    {
        Auth::requirePermission('member', 'delete');
        Security::requirePostAndCsrf();

        $id = Validator::positiveInt($_POST['id'] ?? null);
        if ($id === null) {
            Security::setFlash('error', 'Identificador de miembro inválido.');
            Security::redirect('/index.php?controller=member&action=index');
        }

        $existing = $this->memberModel->getById($id);
        if (!is_array($existing)) {
            Security::setFlash('error', 'Miembro no encontrado.');
            Security::redirect('/index.php?controller=member&action=index');
        }

        $this->memberModel->delete($id);
        Security::setFlash('success', 'Miembro eliminado exitosamente.');
        Security::redirect('/index.php?controller=member&action=index');
    }

    /**
     * Valida los datos del miembro en el servidor.
     *
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    private function validate(array $data, ?int $excludeId, bool $requireStatus): array
    {
        $errors = [];

        $name = (string) ($data['name'] ?? '');
        if (!Validator::lengthBetween($name, 2, 100)) {
            $errors['name'] = 'El nombre es requerido (2 a 100 caracteres).';
        }

        $email = (string) ($data['email'] ?? '');
        if (!Validator::isValidEmail($email, 100)) {
            $errors['email'] = 'El email es requerido y debe tener un formato válido.';
        } elseif ($this->memberModel->emailExists($email, $excludeId)) {
            $errors['email'] = 'El email ya está registrado.';
        }

        $phone = (string) ($data['phone'] ?? '');
        if ($phone !== '' && !Validator::lengthBetween($phone, 5, 20)) {
            $errors['phone'] = 'El teléfono debe tener entre 5 y 20 caracteres.';
        }

        $registrationDate = (string) ($data['registration_date'] ?? '');
        if (!Validator::isValidDate($registrationDate)) {
            $errors['registration_date'] = 'La fecha de inscripción es requerida (YYYY-MM-DD).';
        }

        if ($requireStatus) {
            $status = (string) ($data['status'] ?? '');
            if (!Validator::inWhitelist($status, ['active', 'inactive', 'suspended'])) {
                $errors['status'] = 'El estado seleccionado no es válido.';
            }
        }

        return $errors;
    }
}
