<?php

/**
 * Controlador de Casilleros (SERVIDOR): registro de casilleros, alquiler y liberación.
 * Toda modificación llega por POST con token CSRF.
 */

require_once __DIR__ . '/../models/Locker.php';
require_once __DIR__ . '/../models/Member.php';
require_once __DIR__ . '/SecureController.php';

class LockerController extends SecureController
{
    public const ZONES = ['hombres' => 'Hombres', 'mujeres' => 'Mujeres', 'general' => 'General'];
    public const SIZES = ['pequeño' => 'Pequeño', 'mediano' => 'Mediano', 'grande' => 'Grande'];

    private const LIST_URL = '/index.php?controller=locker&action=index';

    private $lockerModel;

    public function __construct()
    {
        parent::__construct();
        $this->lockerModel = new Locker();
    }

    public function index()
    {
        $this->showIndex([], []);
    }

    public function create()
    {
        $this->showForm(null, [], []);
    }

    public function store()
    {
        $this->requireValidPost();
        [$data, $errors] = self::readLocker($_POST);
        if (!$errors) {
            try {
                $this->lockerModel->create($data);
                $this->redirect(self::LIST_URL . '&success=created');
            } catch (DomainException $e) {
                $errors['code'] = $e->getMessage();
            }
        }
        $this->showForm(null, $_POST, $errors);
    }

    public function edit()
    {
        $locker = $this->findLocker($_GET['id'] ?? null);
        $this->showForm($locker, $locker, []);
    }

    public function update()
    {
        $this->requireValidPost();
        $locker = $this->findLocker($_POST['id'] ?? null);
        [$data, $errors] = self::readLocker($_POST);
        if (!$errors) {
            try {
                $this->lockerModel->update($locker['id'], $data);
                $this->redirect(self::LIST_URL . '&success=updated');
            } catch (DomainException $e) {
                $errors['code'] = $e->getMessage();
            }
        }
        $this->showForm($locker, $_POST, $errors);
    }

    public function delete()
    {
        $this->requireValidPost();
        $locker = $this->findLocker($_POST['id'] ?? null);
        try {
            $this->lockerModel->delete($locker['id']);
        } catch (DomainException $e) {
            $this->showIndex([$e->getMessage()], []);
            return;
        }
        $this->redirect(self::LIST_URL . '&success=deleted');
    }

    public function rent()
    {
        $this->requireValidPost();
        $errors = self::validateRental($_POST);
        if (!$errors) {
            try {
                $this->lockerModel->rent((int) $_POST['locker_id'], (int) $_POST['member_id'], $_POST['start_date'], $_POST['end_date']);
                $this->redirect(self::LIST_URL . '&success=created');
            } catch (DomainException $e) {
                $errors[] = $e->getMessage();
            }
        }
        $this->showIndex(array_values($errors), $_POST);
    }

    public function release()
    {
        $this->requireValidPost();
        $locker = $this->findLocker($_POST['id'] ?? null);
        $this->lockerModel->release($locker['id']);
        $this->redirect(self::LIST_URL . '&success=updated');
    }

    public static function readLocker(array $input)
    {
        $errors = [];
        $code = is_string($input['code'] ?? null) ? strtoupper(trim($input['code'])) : '';
        if (preg_match('/^[A-Z0-9-]{1,10}$/', $code) !== 1) {
            $errors['code'] = 'El código es requerido: letras, números y guion (máximo 10)';
        }
        if (!is_string($input['zone'] ?? null) || !isset(self::ZONES[$input['zone']])) {
            $errors['zone'] = 'Seleccione una zona válida';
        }
        if (!is_string($input['size'] ?? null) || !isset(self::SIZES[$input['size']])) {
            $errors['size'] = 'Seleccione un tamaño válido';
        }
        $price = self::toMoney($input['monthly_price'] ?? null, 0, 1000);
        if ($price === null) {
            $errors['monthly_price'] = 'El precio mensual debe ser un monto entre 0 y 1000';
        }
        if ($errors) {
            return [null, $errors];
        }
        return [[
            'code' => $code,
            'zone' => $input['zone'],
            'size' => $input['size'],
            'monthly_price' => $price,
            'under_maintenance' => !empty($input['under_maintenance']),
        ], []];
    }

    public static function validateRental(array $input)
    {
        $errors = [];
        if (self::toInt($input['locker_id'] ?? null, 1, self::MAX_ID) === null) {
            $errors['locker_id'] = 'Seleccione un casillero';
        }
        if (self::toInt($input['member_id'] ?? null, 1, self::MAX_ID) === null) {
            $errors['member_id'] = 'Seleccione un miembro';
        }
        if (!self::isDate($input['start_date'] ?? null) || !self::isDate($input['end_date'] ?? null)) {
            $errors['dates'] = 'Las fechas no son válidas';
        } elseif ($input['end_date'] < $input['start_date']) {
            $errors['dates'] = 'La fecha de fin no puede ser anterior a la de inicio';
        }
        return $errors;
    }

    private function findLocker($id)
    {
        $id = self::toInt($id, 1, self::MAX_ID);
        $locker = $id === null ? false : $this->lockerModel->getById($id);
        if (!$locker) {
            $this->redirect(self::LIST_URL . '&error=not_found');
        }
        return $locker;
    }

    private function showIndex(array $errors, array $old)
    {
        $lockers = $this->lockerModel->getAll();
        $available = $this->lockerModel->getAvailable();
        $history = $this->lockerModel->getHistory();
        $members = (new Member())->getActive();
        $old = array_filter($old, 'is_scalar');
        require_once __DIR__ . '/../views/lockers/index.php';
    }

    private function showForm($locker, array $old, array $errors)
    {
        $old = array_filter($old, 'is_scalar');
        require_once __DIR__ . '/../views/lockers/form.php';
    }
}
