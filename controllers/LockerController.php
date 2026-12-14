<?php

/**
 * Controlador del módulo Gestionar Casilleros
 *
 * SERVIDOR: reglas de negocio (el CLIENTE no decide nada de esto):
 * - El número de casillero es único (formato: letra + 1 a 3 dígitos, p. ej. A12).
 * - "Ocupado" exige un miembro ACTIVO y una fecha de fin de asignación hoy o después.
 * - Un casillero que no está ocupado no puede tener miembro ni fecha de asignación.
 * - Un miembro solo puede tener un casillero.
 */

require_once __DIR__ . '/BaseCrudController.php';
require_once __DIR__ . '/../models/Locker.php';

class LockerController extends BaseCrudController
{
    /** @var Locker */
    private $lockerModel;

    public function __construct()
    {
        $this->lockerModel = new Locker();
    }

    protected function module(): string
    {
        return 'locker';
    }

    protected function title(): string
    {
        return 'Gestionar Casilleros';
    }

    protected function singular(): string
    {
        return 'casillero';
    }

    protected function model(): BaseModel
    {
        return $this->lockerModel;
    }

    protected function fields(): array
    {
        return [
            'number' => [
                'label' => 'Número', 'type' => 'text', 'required' => true, 'max' => 10,
                'pattern' => '/^[A-Z][0-9]{1,3}$/',
                'patternMessage' => 'use una letra mayúscula y 1 a 3 dígitos (p. ej. A12)'
            ],
            'zone' => ['label' => 'Zona', 'type' => 'select', 'required' => true, 'options' => Locker::ZONES],
            'size' => ['label' => 'Tamaño', 'type' => 'select', 'required' => true, 'options' => Locker::SIZES],
            'status' => [
                'label' => 'Estado', 'type' => 'select', 'required' => true, 'options' => Locker::STATUSES,
                'default' => 'available'
            ],
            'member_id' => [
                'label' => 'Miembro asignado',
                'type' => 'member',
                'help' => 'Solo si el estado es Ocupado',
            ],
            'assigned_until' => [
                'label' => 'Asignado hasta',
                'type' => 'date',
                'help' => 'Solo si el estado es Ocupado',
            ],
            'monthly_fee' => [
                'label' => 'Tarifa mensual (USD)',
                'type' => 'decimal',
                'required' => true,
                'min' => 0,
                'max' => 100,
            ],
        ];
    }

    protected function listColumns(): array
    {
        return [
            'number' => 'Número',
            'zone' => 'Zona',
            'size' => 'Tamaño',
            'status_badge' => 'Estado',
            'member_name' => 'Miembro',
            'assigned_until' => 'Hasta',
            'monthly_fee' => 'Tarifa (USD)',
        ];
    }

    protected function businessRules(array $data, array $errors, ?int $id): array
    {
        if (!isset($errors['number']) && $this->lockerModel->existsWhere('number', $data['number'], $id)) {
            $errors['number'] = 'Ya existe un casillero con ese número';
        }

        if ($data['status'] === 'occupied') {
            if ($data['member_id'] === null && !isset($errors['member_id'])) {
                $errors['member_id'] = 'Un casillero ocupado necesita un miembro asignado';
            }
            if ($data['assigned_until'] === null && !isset($errors['assigned_until'])) {
                $errors['assigned_until'] = 'Indique hasta cuándo está asignado';
            } elseif (!isset($errors['assigned_until']) && $data['assigned_until'] < date('Y-m-d')) {
                $errors['assigned_until'] = 'La fecha de asignación no puede estar en el pasado';
            }
            if ($data['member_id'] !== null && !isset($errors['member_id'])) {
                $member = (new Member())->getById($data['member_id']);
                if ($member !== false && ($member['status'] ?? 'active') !== 'active') {
                    $errors['member_id'] = 'El miembro no está activo';
                } elseif ($this->lockerModel->existsWhere('member_id', $data['member_id'], $id)) {
                    $errors['member_id'] = 'Ese miembro ya tiene otro casillero';
                }
            }
        } elseif ($data['member_id'] !== null || $data['assigned_until'] !== null) {
            $errors['status'] = 'Solo un casillero Ocupado puede tener miembro y fecha de asignación';
        }

        return $errors;
    }

    protected function decorate(array $row): array
    {
        $badges = ['available' => 'ok', 'occupied' => 'under', 'maintenance' => 'over'];
        $row['status_badge'] = [
            'text' => Locker::STATUSES[$row['status']] ?? $row['status'],
            'badge' => $badges[$row['status']] ?? 'empty',
        ];
        return $row;
    }

    protected function summary(array $rows): array
    {
        $count = ['available' => 0, 'occupied' => 0, 'maintenance' => 0];
        foreach ($rows as $row) {
            $count[$row['status']] = ($count[$row['status']] ?? 0) + 1;
        }
        return [
            'Disponibles' => (string) $count['available'],
            'Ocupados' => (string) $count['occupied'],
            'En mantenimiento' => (string) $count['maintenance'],
        ];
    }
}
