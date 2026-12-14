<?php

/**
 * Controlador de Servicios (SERVIDOR): catálogo de servicios y contratos de miembros.
 * Toda modificación llega por POST con token CSRF.
 */

require_once __DIR__ . '/../models/Service.php';
require_once __DIR__ . '/../models/Member.php';
require_once __DIR__ . '/SecureController.php';

class ServiceController extends SecureController
{
    public const STATUSES = ['active' => 'Activo', 'inactive' => 'Inactivo'];

    private const LIST_URL = '/index.php?controller=service&action=index';

    private $serviceModel;

    public function __construct()
    {
        parent::__construct();
        $this->serviceModel = new Service();
    }

    public function index()
    {
        $this->showIndex([], []);
    }

    public function create()
    {
        $this->showForm(null, ['status' => 'active'], []);
    }

    public function store()
    {
        $this->requireValidPost();
        [$data, $errors] = self::readService($_POST);
        if (!$errors) {
            try {
                $this->serviceModel->create($data);
                $this->redirect(self::LIST_URL . '&success=created');
            } catch (DomainException $e) {
                $errors['name'] = $e->getMessage();
            }
        }
        $this->showForm(null, $_POST, $errors);
    }

    public function edit()
    {
        $service = $this->findService($_GET['id'] ?? null);
        $this->showForm($service, $service, []);
    }

    public function update()
    {
        $this->requireValidPost();
        $service = $this->findService($_POST['id'] ?? null);
        [$data, $errors] = self::readService($_POST);
        if (!$errors) {
            try {
                $this->serviceModel->update($service['id'], $data);
                $this->redirect(self::LIST_URL . '&success=updated');
            } catch (DomainException $e) {
                $errors['name'] = $e->getMessage();
            }
        }
        $this->showForm($service, $_POST, $errors);
    }

    public function delete()
    {
        $this->requireValidPost();
        $service = $this->findService($_POST['id'] ?? null);
        try {
            $this->serviceModel->delete($service['id']);
        } catch (DomainException $e) {
            $this->showIndex([$e->getMessage()], []);
            return;
        }
        $this->redirect(self::LIST_URL . '&success=deleted');
    }

    /** Contrata un servicio para un miembro */
    public function contract()
    {
        $this->requireValidPost();
        $errors = self::validateContract($_POST);
        if (!$errors) {
            try {
                $this->serviceModel->contract(
                    (int) $_POST['member_id'],
                    (int) $_POST['service_id'],
                    $_POST['start_date'],
                    $_POST['end_date']
                );
                $this->redirect(self::LIST_URL . '&success=created');
            } catch (DomainException $e) {
                $errors[] = $e->getMessage();
            }
        }
        $this->showIndex(array_values($errors), $_POST);
    }

    public function cancel()
    {
        $this->requireValidPost();
        $id = self::toInt($_POST['id'] ?? null, 1, self::MAX_ID);
        if ($id !== null) {
            $this->serviceModel->cancelContract($id);
        }
        $this->redirect(self::LIST_URL . '&success=deleted');
    }

    /** @return array{0: array|null, 1: array} datos limpios y errores */
    public static function readService(array $input)
    {
        $errors = [];
        if (!self::isText($input['name'] ?? null, 100)) {
            $errors['name'] = 'El nombre es requerido (máximo 100 caracteres)';
        }
        $description = self::optionalText($input['description'] ?? null, 500);
        if ($description === false) {
            $errors['description'] = 'La descripción admite hasta 500 caracteres';
        }
        $price = self::toMoney($input['price'] ?? null, 0, 10000);
        if ($price === null) {
            $errors['price'] = 'El precio debe ser un monto entre 0 y 10000';
        }
        $duration = null;
        if (($input['duration_minutes'] ?? '') !== '') {
            $duration = self::toInt($input['duration_minutes'], 1, 600);
            if ($duration === null) {
                $errors['duration_minutes'] = 'La duración debe estar entre 1 y 600 minutos';
            }
        }
        if (!is_string($input['status'] ?? null) || !isset(self::STATUSES[$input['status']])) {
            $errors['status'] = 'Seleccione un estado válido';
        }
        if ($errors) {
            return [null, $errors];
        }
        return [[
            'name' => trim($input['name']),
            'description' => $description,
            'price' => $price,
            'duration_minutes' => $duration,
            'status' => $input['status'],
        ], []];
    }

    public static function validateContract(array $input)
    {
        $errors = [];
        if (self::toInt($input['member_id'] ?? null, 1, self::MAX_ID) === null) {
            $errors['member_id'] = 'Seleccione un miembro';
        }
        if (self::toInt($input['service_id'] ?? null, 1, self::MAX_ID) === null) {
            $errors['service_id'] = 'Seleccione un servicio';
        }
        if (!self::isDate($input['start_date'] ?? null) || !self::isDate($input['end_date'] ?? null)) {
            $errors['dates'] = 'Las fechas no son válidas';
        } elseif ($input['end_date'] < $input['start_date']) {
            $errors['dates'] = 'La fecha de fin no puede ser anterior a la de inicio';
        }
        return $errors;
    }

    private function findService($id)
    {
        $id = self::toInt($id, 1, self::MAX_ID);
        $service = $id === null ? false : $this->serviceModel->getById($id);
        if (!$service) {
            $this->redirect(self::LIST_URL . '&error=not_found');
        }
        return $service;
    }

    private function showIndex(array $errors, array $old)
    {
        $services = $this->serviceModel->getAll();
        $activeServices = $this->serviceModel->getActive();
        $contracts = $this->serviceModel->getContracts();
        $members = (new Member())->getActive();
        $old = array_filter($old, 'is_scalar');
        require_once __DIR__ . '/../views/services/index.php';
    }

    private function showForm($service, array $old, array $errors)
    {
        $old = array_filter($old, 'is_scalar');
        require_once __DIR__ . '/../views/services/form.php';
    }
}
