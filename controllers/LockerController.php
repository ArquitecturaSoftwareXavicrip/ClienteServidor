<?php
/**
 * Controlador de Casilleros
 *
 * Maneja las peticiones HTTP del CLIENTE para gestionar casilleros y su asignación a miembros.
 * Toda la validación y las reglas de negocio se ejecutan en el SERVIDOR.
 */

require_once __DIR__ . '/../models/Locker.php';
require_once __DIR__ . '/../models/Member.php';

class LockerController
{
    private const INDEX_URL = '/index.php?controller=locker&action=index';

    private Locker $lockerModel;
    private Member $memberModel;

    public function __construct()
    {
        $this->lockerModel = new Locker();
        $this->memberModel = new Member();
    }

    /**
     * Lista los casilleros aplicando filtros GET opcionales.
     *
     * @return void
     */
    public function index(): void
    {
        // SERVIDOR: Normaliza filtros recibidos desde el CLIENTE
        $filters = $this->extractFilters($_GET);
        $hasActiveFilters = ($filters['status'] !== '' || $filters['location'] !== '' || $filters['member_id'] !== '');

        $lockers = $this->lockerModel->getAll($filters);
        $members = $this->memberModel->getAll();

        require_once __DIR__ . '/../views/lockers/index.php';
    }

    /**
     * Muestra el formulario de alta de casillero.
     *
     * @return void
     */
    public function create(): void
    {
        $errors = [];
        $locker = ['locker_number' => '', 'location' => '', 'status' => 'available'];

        require_once __DIR__ . '/../views/lockers/create.php';
    }

    /**
     * Procesa el POST de alta de casillero.
     *
     * @return void
     */
    public function store(): void
    {
        $this->requirePost();

        $locker = $this->extractLockerInput($_POST);
        $errors = $this->validateLocker($locker, null);

        if (empty($errors)) {
            if ($this->lockerModel->create($locker) > 0) {
                $this->redirect(self::INDEX_URL . '&success=created');
            }
            $errors['locker_number'] = 'Ya existe un casillero con ese número';
        }

        require_once __DIR__ . '/../views/lockers/create.php';
    }

    /**
     * Muestra el formulario de edición.
     *
     * @return void
     */
    public function edit(): void
    {
        $id = $this->parsePositiveInt($_GET['id'] ?? null);
        $locker = $id === null ? false : $this->lockerModel->getById($id);
        if ($locker === false) {
            $this->redirect(self::INDEX_URL . '&error=not_found');
        }

        $errors = [];

        require_once __DIR__ . '/../views/lockers/edit.php';
    }

    /**
     * Procesa el POST de edición de casillero.
     *
     * @return void
     */
    public function update(): void
    {
        $this->requirePost();

        $id = $this->parsePositiveInt($_POST['id'] ?? null);
        $existing = $id === null ? false : $this->lockerModel->getById($id);
        if ($id === null || $existing === false) {
            $this->redirect(self::INDEX_URL . '&error=not_found');
        }

        $input = $this->extractLockerInput($_POST);
        $isOccupied = ($existing['status'] === 'occupied');
        $statusTampered = false;
        if ($isOccupied) {
            // SERVIDOR: la ocupación solo cambia mediante asignar/liberar. El formulario no envía
            // estado para un casillero ocupado; si llega uno distinto, la petición fue manipulada.
            $sentStatus = trim((string) ($_POST['status'] ?? ''));
            $statusTampered = ($sentStatus !== '' && $sentStatus !== 'occupied');
            $input['status'] = 'occupied';
        }

        $errors = $this->validateLocker($input, $id, $isOccupied);
        if ($statusTampered) {
            $errors['status'] = 'Libere el casillero antes de cambiar su estado';
        }

        if (empty($errors)) {
            if ($this->lockerModel->update($id, $input)) {
                $this->redirect(self::INDEX_URL . '&success=updated');
            }
            $errors['locker_number'] = 'Ya existe un casillero con ese número';
        }

        $locker = array_merge($existing, $input, ['id' => $existing['id'], 'status' => $existing['status']]);
        if (!$isOccupied) {
            $locker['status'] = $input['status'];
        }

        require_once __DIR__ . '/../views/lockers/edit.php';
    }

    /**
     * Muestra el formulario para asignar un casillero disponible a un miembro.
     *
     * @return void
     */
    public function assign(): void
    {
        $id = $this->parsePositiveInt($_GET['id'] ?? null);
        $locker = $id === null ? false : $this->lockerModel->getById($id);
        if ($locker === false) {
            $this->redirect(self::INDEX_URL . '&error=not_found');
        }
        if ($locker['status'] !== 'available') {
            $this->redirect(self::INDEX_URL . '&error=locker_unavailable');
        }

        $members = $this->lockerModel->getAssignableMembers();
        $errors = [];
        $memberId = '';

        require_once __DIR__ . '/../views/lockers/assign.php';
    }

    /**
     * Procesa el POST de asignación de casillero a miembro.
     *
     * @return void
     */
    public function storeAssignment(): void
    {
        $this->requirePost();

        $id = $this->parsePositiveInt($_POST['id'] ?? null);
        $locker = $id === null ? false : $this->lockerModel->getById($id);
        if ($id === null || $locker === false) {
            $this->redirect(self::INDEX_URL . '&error=not_found');
        }
        if ($locker['status'] !== 'available') {
            $this->redirect(self::INDEX_URL . '&error=locker_unavailable');
        }

        $memberId = trim((string) ($_POST['member_id'] ?? ''));
        $errors = $this->validateAssignment($memberId);

        if (empty($errors)) {
            if ($this->lockerModel->assign($id, (int) $memberId)) {
                $this->redirect(self::INDEX_URL . '&success=assigned');
            }

            // SERVIDOR: otra petición ocupó el casillero (o asignó otro al miembro) entre la validación y la escritura
            $current = $this->lockerModel->getById($id);
            if ($current !== false && $current['status'] === 'available') {
                $errors['member_id'] = 'El miembro ya tiene un casillero asignado';
            } else {
                $this->redirect(self::INDEX_URL . '&error=locker_unavailable');
            }
        }

        $members = $this->lockerModel->getAssignableMembers();

        require_once __DIR__ . '/../views/lockers/assign.php';
    }

    /**
     * Libera un casillero ocupado (solo POST).
     *
     * @return void
     */
    public function release(): void
    {
        $this->requirePost();

        $id = $this->parsePositiveInt($_POST['id'] ?? null);
        if ($id === null || $this->lockerModel->getById($id) === false) {
            $this->redirect(self::INDEX_URL . '&error=not_found');
        }

        if ($this->lockerModel->release($id)) {
            $this->redirect(self::INDEX_URL . '&success=released');
        }

        $this->redirect(self::INDEX_URL . '&error=release_failed');
    }

    /**
     * Elimina un casillero que no esté ocupado (solo POST).
     *
     * @return void
     */
    public function delete(): void
    {
        $this->requirePost();

        $id = $this->parsePositiveInt($_POST['id'] ?? null);
        $locker = $id === null ? false : $this->lockerModel->getById($id);
        if ($id === null || $locker === false) {
            $this->redirect(self::INDEX_URL . '&error=not_found');
        }

        if ($locker['status'] === 'occupied') {
            $this->redirect(self::INDEX_URL . '&error=locker_occupied');
        }

        if ($this->lockerModel->delete($id)) {
            $this->redirect(self::INDEX_URL . '&success=deleted');
        }

        // SERVIDOR: pudo ocuparse justo antes de borrar
        $current = $this->lockerModel->getById($id);
        if ($current !== false && $current['status'] === 'occupied') {
            $this->redirect(self::INDEX_URL . '&error=locker_occupied');
        }

        $this->redirect(self::INDEX_URL . '&error=delete_failed');
    }

    /**
     * SERVIDOR: Normaliza los criterios GET permitidos para el listado.
     *
     * @param array<string, mixed> $query
     * @return array<string, string>
     */
    private function extractFilters(array $query): array
    {
        $status = trim((string) ($query['status'] ?? ''));
        if (!array_key_exists($status, Locker::STATUSES)) {
            $status = '';
        }

        $location = trim((string) ($query['location'] ?? ''));
        if (!in_array($location, Locker::LOCATIONS, true)) {
            $location = '';
        }

        $memberId = $this->parsePositiveInt($query['member_id'] ?? null);

        return [
            'status' => $status,
            'location' => $location,
            'member_id' => $memberId === null ? '' : (string) $memberId,
        ];
    }

    /**
     * @param array<string, mixed> $source
     * @return array<string, string>
     */
    private function extractLockerInput(array $source): array
    {
        return [
            'locker_number' => trim((string) ($source['locker_number'] ?? '')),
            'location' => trim((string) ($source['location'] ?? '')),
            'status' => trim((string) ($source['status'] ?? 'available')),
        ];
    }

    /**
     * SERVIDOR: Valida los campos de un casillero según data-model.md.
     *
     * @param array<string, string> $data
     * @param int|null $excludeId ID del casillero editado (para la unicidad)
     * @param bool $isOccupied Si el casillero está ocupado, el estado no se valida como editable
     * @return array<string, string>
     */
    private function validateLocker(array $data, ?int $excludeId, bool $isOccupied = false): array
    {
        $errors = [];

        if ($data['locker_number'] === '') {
            $errors['locker_number'] = 'El número del casillero es obligatorio';
        } elseif ($this->stringLength($data['locker_number']) > 20) {
            $errors['locker_number'] = 'El número no puede superar 20 caracteres';
        } elseif ($this->lockerModel->numberExists($data['locker_number'], $excludeId)) {
            $errors['locker_number'] = 'Ya existe un casillero con ese número';
        }

        if (!in_array($data['location'], Locker::LOCATIONS, true)) {
            $errors['location'] = 'Seleccione una ubicación válida';
        }

        if (!$isOccupied && !in_array($data['status'], Locker::EDITABLE_STATUSES, true)) {
            $errors['status'] = 'Seleccione un estado válido';
        }

        return $errors;
    }

    /**
     * SERVIDOR: Valida que el miembro exista, esté activo y no tenga casillero.
     *
     * @param string $memberId
     * @return array<string, string>
     */
    private function validateAssignment(string $memberId): array
    {
        $id = $this->parsePositiveInt($memberId);
        if ($id === null) {
            return ['member_id' => 'Seleccione un miembro válido'];
        }

        $member = $this->memberModel->getById($id);
        if ($member === false) {
            return ['member_id' => 'Seleccione un miembro válido'];
        }

        if (($member['status'] ?? '') !== 'active') {
            return ['member_id' => 'El miembro no está activo'];
        }

        $current = $this->lockerModel->getByMemberId($id);
        if ($current !== false) {
            return ['member_id' => 'El miembro ya tiene el casillero ' . $current['locker_number']];
        }

        return [];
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

    private function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}
