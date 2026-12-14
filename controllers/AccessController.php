<?php

/**
 * Controlador del módulo Gestionar Accesos (entradas y salidas del gimnasio)
 *
 * SERVIDOR: reglas de negocio:
 * - Solo un miembro ACTIVO puede registrar una entrada.
 * - No se registra una entrada si el miembro ya está dentro, ni una salida si no entró.
 * - La fecha y hora las pone el SERVIDOR de base de datos: el CLIENTE no las envía.
 * - Es una bitácora: los registros no se editan (solo se crean o se eliminan).
 */

require_once __DIR__ . '/BaseCrudController.php';
require_once __DIR__ . '/../models/AccessLog.php';

class AccessController extends BaseCrudController
{
    /** @var AccessLog */
    private $accessModel;

    public function __construct()
    {
        $this->accessModel = new AccessLog();
    }

    protected function module(): string
    {
        return 'access';
    }

    protected function title(): string
    {
        return 'Gestionar Accesos';
    }

    protected function singular(): string
    {
        return 'registro de acceso';
    }

    protected function model(): BaseModel
    {
        return $this->accessModel;
    }

    protected function allowEdit(): bool
    {
        return false;
    }

    protected function fields(): array
    {
        return [
            'member_id' => ['label' => 'Miembro', 'type' => 'member', 'required' => true],
            'access_type' => [
                'label' => 'Tipo',
                'type' => 'select',
                'required' => true,
                'options' => AccessLog::TYPES,
                'default' => 'entry',
            ],
            'method' => [
                'label' => 'Método',
                'type' => 'select',
                'required' => true,
                'options' => AccessLog::METHODS,
                'default' => 'card',
            ],
            'notes' => ['label' => 'Observaciones', 'type' => 'textarea', 'max' => 255],
        ];
    }

    protected function listColumns(): array
    {
        return [
            'access_time_text' => 'Fecha y hora (servidor)',
            'member_name' => 'Miembro',
            'type_badge' => 'Tipo',
            'method' => 'Método',
            'notes' => 'Observaciones',
        ];
    }

    protected function businessRules(array $data, array $errors, ?int $id): array
    {
        if (isset($errors['member_id']) || isset($errors['access_type']) || $data['member_id'] === null) {
            return $errors;
        }

        $member = (new Member())->getById($data['member_id']);
        $last = $this->accessModel->lastTypeForMember($data['member_id']);

        if ($data['access_type'] === 'entry') {
            if ($member !== false && ($member['status'] ?? 'active') !== 'active') {
                $errors['member_id'] = 'Acceso denegado: el miembro no está activo';
            } elseif ($last === 'entry') {
                $errors['access_type'] = 'El miembro ya está dentro: registre primero su salida';
            }
        } elseif ($last !== 'entry') {
            $errors['access_type'] = 'No se puede registrar la salida: el miembro no ha entrado';
        }
        return $errors;
    }

    protected function decorate(array $row): array
    {
        $row['type_badge'] = $row['access_type'] === 'entry'
            ? ['text' => 'Entrada', 'badge' => 'ok']
            : ['text' => 'Salida', 'badge' => 'empty'];
        return $row;
    }

    protected function summary(array $rows): array
    {
        return [
            'Miembros dentro ahora' => (string) $this->accessModel->countInside(),
            'Hora del servidor' => date('Y-m-d H:i:s'),
        ];
    }
}
