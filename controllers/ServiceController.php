<?php
/**
 * Controlador de Servicios del Gimnasio
 *
 * Maneja las peticiones HTTP del CLIENTE para administrar el catálogo de servicios
 * y sus contrataciones por miembros, coordinando en el SERVIDOR la validación y PDO.
 */

require_once __DIR__ . '/../models/Service.php';
require_once __DIR__ . '/../models/ServiceRequest.php';
require_once __DIR__ . '/../models/Member.php';

class ServiceController
{
    private Service $serviceModel;
    private ServiceRequest $requestModel;
    private Member $memberModel;

    public function __construct()
    {
        $this->serviceModel = new Service();
        $this->requestModel = new ServiceRequest();
        $this->memberModel = new Member();
    }

    /**
     * Lista el catálogo de servicios aplicando filtros GET opcionales.
     *
     * @return void
     */
    public function index(): void
    {
        // SERVIDOR: Normaliza y valida filtros recibidos desde el CLIENTE
        $filters = $this->extractFilters($_GET);
        $hasActiveFilters = (
            $filters['category'] !== ''
            || $filters['status'] !== ''
            || $filters['search'] !== ''
        );

        $services = $this->serviceModel->getAll($filters);

        // SERVIDOR: Genera respuesta HTML para el CLIENTE
        require_once __DIR__ . '/../views/services/index.php';
    }

    /**
     * Muestra el formulario para registrar un nuevo servicio.
     *
     * @return void
     */
    public function create(): void
    {
        $errors = [];
        $service = [
            'name' => '',
            'category' => '',
            'price' => '',
            'duration_minutes' => '',
            'specialist' => '',
            'description' => '',
            'status' => 'available',
        ];

        require_once __DIR__ . '/../views/services/create.php';
    }

    /**
     * Procesa la petición POST del CLIENTE para crear un nuevo servicio.
     *
     * @return void
     */
    public function store(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('/index.php?controller=service&action=index');
        }

        // SERVIDOR: Valida entradas enviadas por el CLIENTE
        $service = $this->extractServiceInput($_POST);
        $errors = $this->validateService($service);

        if (empty($errors)) {
            $this->serviceModel->create($this->normalizeServicePayload($service));
            $this->redirect('/index.php?controller=service&action=index&success=created');
        }

        require_once __DIR__ . '/../views/services/create.php';
    }

    /**
     * Muestra el detalle del servicio y su historial de contrataciones.
     *
     * @return void
     */
    public function show(): void
    {
        $id = $this->parsePositiveInt($_GET['id'] ?? null);
        if ($id === null) {
            $this->redirect('/index.php?controller=service&action=index&error=not_found');
        }

        $service = $this->serviceModel->getById($id);
        if ($service === false) {
            $this->redirect('/index.php?controller=service&action=index&error=not_found');
        }

        $requests = $this->requestModel->getByServiceId($id);

        require_once __DIR__ . '/../views/services/show.php';
    }

    /**
     * Muestra el formulario para editar un servicio existente.
     *
     * @return void
     */
    public function edit(): void
    {
        $id = $this->parsePositiveInt($_GET['id'] ?? null);
        if ($id === null) {
            $this->redirect('/index.php?controller=service&action=index&error=not_found');
        }

        $service = $this->serviceModel->getById($id);
        if ($service === false) {
            $this->redirect('/index.php?controller=service&action=index&error=not_found');
        }

        $errors = [];

        require_once __DIR__ . '/../views/services/edit.php';
    }

    /**
     * Procesa la petición POST del CLIENTE para actualizar un servicio existente.
     *
     * @return void
     */
    public function update(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('/index.php?controller=service&action=index');
        }

        $id = $this->parsePositiveInt($_POST['id'] ?? null);
        if ($id === null) {
            $this->redirect('/index.php?controller=service&action=index&error=not_found');
        }

        $existing = $this->serviceModel->getById($id);
        if ($existing === false) {
            $this->redirect('/index.php?controller=service&action=index&error=not_found');
        }

        // SERVIDOR: Valida y preserva datos ingresados si ocurren errores
        $input = $this->extractServiceInput($_POST);
        $errors = $this->validateService($input, $id);

        if (empty($errors)) {
            $this->serviceModel->update($id, $this->normalizeServicePayload($input));
            $this->redirect('/index.php?controller=service&action=index&success=updated');
        }

        $service = array_merge($existing, $input, ['id' => $existing['id']]);

        require_once __DIR__ . '/../views/services/edit.php';
    }

    /**
     * Elimina un servicio sin contrataciones; si tiene historial bloquea el borrado.
     *
     * @return void
     */
    public function delete(): void
    {
        $id = $this->parsePositiveInt($_GET['id'] ?? null);
        if ($id === null) {
            $this->redirect('/index.php?controller=service&action=index&error=not_found');
        }

        $existing = $this->serviceModel->getById($id);
        if ($existing === false) {
            $this->redirect('/index.php?controller=service&action=index&error=not_found');
        }

        if ($this->serviceModel->hasRequests($id)) {
            $this->redirect('/index.php?controller=service&action=index&error=service_has_requests');
        }

        if ($this->serviceModel->delete($id)) {
            $this->redirect('/index.php?controller=service&action=index&success=deleted');
        }

        $this->redirect('/index.php?controller=service&action=index&error=delete_failed');
    }

    /**
     * Muestra el formulario para registrar una contratación sobre un servicio disponible.
     *
     * @return void
     */
    public function createRequest(): void
    {
        $serviceId = $this->parsePositiveInt($_GET['service_id'] ?? null);
        if ($serviceId === null) {
            $this->redirect('/index.php?controller=service&action=index&error=not_found');
        }

        $service = $this->serviceModel->getById($serviceId);
        if ($service === false) {
            $this->redirect('/index.php?controller=service&action=index&error=not_found');
        }

        if (($service['status'] ?? '') !== 'available') {
            $this->redirect(
                '/index.php?controller=service&action=show&id=' . $serviceId . '&error=service_unavailable'
            );
        }

        $members = $this->memberModel->getAll();
        $errors = [];
        $requestItem = [
            'service_id' => $serviceId,
            'member_id' => '',
            'service_date' => date('Y-m-d'),
            'agreed_amount' => number_format((float) $service['price'], 2, '.', ''),
            'status' => 'pending',
            'notes' => '',
        ];

        require_once __DIR__ . '/../views/services/request_create.php';
    }

    /**
     * Procesa la petición POST del CLIENTE para registrar una nueva contratación.
     *
     * @return void
     */
    public function storeRequest(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('/index.php?controller=service&action=index');
        }

        $serviceId = $this->parsePositiveInt($_POST['service_id'] ?? null);
        if ($serviceId === null) {
            $this->redirect('/index.php?controller=service&action=index&error=not_found');
        }

        $service = $this->serviceModel->getById($serviceId);
        if ($service === false) {
            $this->redirect('/index.php?controller=service&action=index&error=not_found');
        }

        if (($service['status'] ?? '') !== 'available') {
            $this->redirect(
                '/index.php?controller=service&action=show&id=' . $serviceId . '&error=service_unavailable'
            );
        }

        // SERVIDOR: Valida los datos de la contratación
        $requestItem = $this->extractRequestInput($_POST, $serviceId);
        $errors = $this->validateRequest($requestItem);

        if (empty($errors)) {
            $this->requestModel->create($this->normalizeRequestPayload($requestItem, $serviceId));
            $this->redirect('/index.php?controller=service&action=show&id=' . $serviceId . '&success=created');
        }

        $members = $this->memberModel->getAll();

        require_once __DIR__ . '/../views/services/request_create.php';
    }

    /**
     * Muestra el formulario para editar una contratación existente.
     *
     * @return void
     */
    public function editRequest(): void
    {
        $id = $this->parsePositiveInt($_GET['id'] ?? null);
        if ($id === null) {
            $this->redirect('/index.php?controller=service&action=index&error=not_found');
        }

        $requestItem = $this->requestModel->getById($id);
        if ($requestItem === false) {
            $this->redirect('/index.php?controller=service&action=index&error=not_found');
        }

        $service = $this->serviceModel->getById((int) $requestItem['service_id']);
        if ($service === false) {
            $this->redirect('/index.php?controller=service&action=index&error=not_found');
        }

        $members = $this->memberModel->getAll();
        $errors = [];

        require_once __DIR__ . '/../views/services/request_edit.php';
    }

    /**
     * Procesa la petición POST del CLIENTE para actualizar una contratación existente.
     *
     * @return void
     */
    public function updateRequest(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('/index.php?controller=service&action=index');
        }

        $id = $this->parsePositiveInt($_POST['id'] ?? null);
        if ($id === null) {
            $this->redirect('/index.php?controller=service&action=index&error=not_found');
        }

        $existing = $this->requestModel->getById($id);
        if ($existing === false) {
            $this->redirect('/index.php?controller=service&action=index&error=not_found');
        }

        $serviceId = (int) $existing['service_id'];
        $service = $this->serviceModel->getById($serviceId);
        if ($service === false) {
            $this->redirect('/index.php?controller=service&action=index&error=not_found');
        }

        // SERVIDOR: Valida y preserva datos editados en caso de error
        $input = $this->extractRequestInput($_POST, $serviceId);
        $errors = $this->validateRequest($input);

        if (empty($errors)) {
            $this->requestModel->update($id, $this->normalizeRequestPayload($input, $serviceId));
            $this->redirect('/index.php?controller=service&action=show&id=' . $serviceId . '&success=updated');
        }

        $requestItem = array_merge($existing, $input, [
            'id' => $existing['id'],
            'service_id' => $serviceId,
        ]);
        $members = $this->memberModel->getAll();

        require_once __DIR__ . '/../views/services/request_edit.php';
    }

    /**
     * Elimina una contratación individual manteniendo intacto el servicio padre.
     *
     * @return void
     */
    public function deleteRequest(): void
    {
        $id = $this->parsePositiveInt($_GET['id'] ?? null);
        if ($id === null) {
            $this->redirect('/index.php?controller=service&action=index&error=not_found');
        }

        $existing = $this->requestModel->getById($id);
        if ($existing === false) {
            $this->redirect('/index.php?controller=service&action=index&error=not_found');
        }

        $serviceId = (int) $existing['service_id'];

        if ($this->requestModel->delete($id)) {
            $this->redirect('/index.php?controller=service&action=show&id=' . $serviceId . '&success=deleted');
        }

        $this->redirect('/index.php?controller=service&action=show&id=' . $serviceId . '&error=delete_failed');
    }

    /**
     * SERVIDOR: Normaliza criterios de filtro GET permitidos.
     *
     * @param array<string, mixed> $query
     * @return array<string, string>
     */
    private function extractFilters(array $query): array
    {
        $category = trim((string) ($query['category'] ?? ''));
        if (!in_array($category, Service::CATEGORIES, true)) {
            $category = '';
        }

        $status = trim((string) ($query['status'] ?? ''));
        if (!array_key_exists($status, Service::STATUSES)) {
            $status = '';
        }

        $search = trim((string) ($query['search'] ?? ''));

        return [
            'category' => $category,
            'status' => $status,
            'search' => $search,
        ];
    }

    /**
     * @param array<string, mixed> $source
     * @return array<string, string>
     */
    private function extractServiceInput(array $source): array
    {
        return [
            'name' => trim((string) ($source['name'] ?? '')),
            'category' => trim((string) ($source['category'] ?? '')),
            'price' => trim((string) ($source['price'] ?? '')),
            'duration_minutes' => trim((string) ($source['duration_minutes'] ?? '')),
            'specialist' => trim((string) ($source['specialist'] ?? '')),
            'description' => trim((string) ($source['description'] ?? '')),
            'status' => trim((string) ($source['status'] ?? 'available')),
        ];
    }

    /**
     * SERVIDOR: Valida los campos de un servicio según data-model.md.
     *
     * @param array<string, string> $data
     * @param int|null $excludeId
     * @return array<string, string>
     */
    private function validateService(array $data, ?int $excludeId = null): array
    {
        $errors = [];

        if ($data['name'] === '') {
            $errors['name'] = 'El nombre del servicio es requerido';
        } elseif ($this->stringLength($data['name']) > 100) {
            $errors['name'] = 'El nombre no puede superar 100 caracteres';
        } elseif ($this->serviceModel->nameExists($data['name'], $excludeId)) {
            $errors['name'] = 'Ya existe un servicio registrado con ese nombre';
        }

        if (!in_array($data['category'], Service::CATEGORIES, true)) {
            $errors['category'] = 'Debe seleccionar una categoría válida';
        }

        if (
            $data['price'] === ''
            || !is_numeric($data['price'])
            || (float) $data['price'] < 0
            || (float) $data['price'] > 10000
        ) {
            $errors['price'] = 'El precio debe ser un valor numérico entre 0.00 y 10000.00';
        }

        $duration = filter_var($data['duration_minutes'], FILTER_VALIDATE_INT);
        if ($duration === false || $duration < 5 || $duration > 480) {
            $errors['duration_minutes'] = 'La duración debe ser un número entero entre 5 y 480 minutos';
        }

        if ($data['specialist'] !== '' && $this->stringLength($data['specialist']) > 100) {
            $errors['specialist'] = 'El nombre del especialista no puede superar 100 caracteres';
        }

        if (!array_key_exists($data['status'], Service::STATUSES)) {
            $errors['status'] = 'El estado seleccionado no es válido';
        }

        return $errors;
    }

    /**
     * @param array<string, string> $data
     * @return array<string, mixed>
     */
    private function normalizeServicePayload(array $data): array
    {
        return [
            'name' => $data['name'],
            'category' => $data['category'],
            'price' => number_format((float) $data['price'], 2, '.', ''),
            'duration_minutes' => (int) $data['duration_minutes'],
            'specialist' => $data['specialist'] !== '' ? $data['specialist'] : null,
            'description' => $data['description'] !== '' ? $data['description'] : null,
            'status' => $data['status'],
        ];
    }

    /**
     * @param array<string, mixed> $source
     * @param int $serviceId
     * @return array<string, mixed>
     */
    private function extractRequestInput(array $source, int $serviceId): array
    {
        return [
            'service_id' => $serviceId,
            'member_id' => trim((string) ($source['member_id'] ?? '')),
            'service_date' => trim((string) ($source['service_date'] ?? '')),
            'agreed_amount' => trim((string) ($source['agreed_amount'] ?? '')),
            'status' => trim((string) ($source['status'] ?? 'pending')),
            'notes' => trim((string) ($source['notes'] ?? '')),
        ];
    }

    /**
     * SERVIDOR: Valida los campos de una contratación según data-model.md.
     *
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    private function validateRequest(array $data): array
    {
        $errors = [];

        $memberId = $this->parsePositiveInt($data['member_id'] ?? null);
        if ($memberId === null || $this->memberModel->getById($memberId) === false) {
            $errors['member_id'] = 'Debe seleccionar un miembro válido';
        }

        $serviceDate = (string) $data['service_date'];
        if ($serviceDate === '' || !$this->isValidDate($serviceDate)) {
            $errors['service_date'] = 'La fecha del servicio es requerida y debe tener un formato válido';
        }

        $amount = (string) $data['agreed_amount'];
        if (
            $amount === ''
            || !is_numeric($amount)
            || (float) $amount < 0
            || (float) $amount > 10000
        ) {
            $errors['agreed_amount'] = 'El monto acordado debe ser un valor numérico entre 0.00 y 10000.00';
        }

        if (!array_key_exists((string) $data['status'], ServiceRequest::STATUSES)) {
            $errors['status'] = 'El estado de la contratación no es válido';
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $data
     * @param int $serviceId
     * @return array<string, mixed>
     */
    private function normalizeRequestPayload(array $data, int $serviceId): array
    {
        $notes = (string) $data['notes'];

        return [
            'service_id' => $serviceId,
            'member_id' => (int) $data['member_id'],
            'service_date' => (string) $data['service_date'],
            'agreed_amount' => number_format((float) $data['agreed_amount'], 2, '.', ''),
            'status' => (string) $data['status'],
            'notes' => $notes !== '' ? $notes : null,
        ];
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

    private function isValidDate(string $date): bool
    {
        $parsed = DateTime::createFromFormat('Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    private function stringLength(string $value): int
    {
        if (function_exists('mb_strlen')) {
            return mb_strlen($value, 'UTF-8');
        }

        return strlen($value);
    }

    private function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}
