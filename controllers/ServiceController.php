<?php

/**
 * Controlador del módulo Servicios
 *
 * SERVIDOR: valida los datos del CLIENTE y aplica las reglas de negocio:
 * - El nombre del servicio es único.
 * - Precio entre 0 y 1000, duración entre 15 y 480 minutos, cupo entre 1 y 100.
 */

require_once __DIR__ . '/BaseCrudController.php';
require_once __DIR__ . '/../models/Service.php';

class ServiceController extends BaseCrudController
{
    /** @var Service */
    private $serviceModel;

    public function __construct()
    {
        $this->serviceModel = new Service();
    }

    protected function module(): string
    {
        return 'service';
    }

    protected function title(): string
    {
        return 'Gestionar Servicios';
    }

    protected function singular(): string
    {
        return 'servicio';
    }

    protected function model(): BaseModel
    {
        return $this->serviceModel;
    }

    protected function fields(): array
    {
        return [
            'name' => ['label' => 'Nombre', 'type' => 'text', 'required' => true, 'max' => 100],
            'category' => [
                'label' => 'Categoría',
                'type' => 'select',
                'required' => true,
                'options' => Service::CATEGORIES,
            ],
            'price' => ['label' => 'Precio (USD)', 'type' => 'decimal', 'required' => true, 'min' => 0, 'max' => 1000],
            'duration_minutes' => [
                'label' => 'Duración (min)',
                'type' => 'int',
                'required' => true,
                'min' => 15,
                'max' => 480,
            ],
            'capacity' => ['label' => 'Cupo por sesión', 'type' => 'int', 'required' => true, 'min' => 1, 'max' => 100],
            'description' => ['label' => 'Descripción', 'type' => 'textarea', 'max' => 1000],
            'active' => ['label' => 'Activo', 'type' => 'bool', 'default' => '1'],
        ];
    }

    protected function listColumns(): array
    {
        return [
            'name' => 'Servicio',
            'category' => 'Categoría',
            'price' => 'Precio (USD)',
            'duration_minutes' => 'Duración (min)',
            'capacity' => 'Cupo',
            'active' => 'Activo',
        ];
    }

    protected function businessRules(array $data, array $errors, ?int $id): array
    {
        // Regla: no puede haber dos servicios con el mismo nombre
        if (!isset($errors['name']) && $this->serviceModel->existsWhere('name', $data['name'], $id)) {
            $errors['name'] = 'Ya existe un servicio con ese nombre';
        }
        return $errors;
    }

    protected function summary(array $rows): array
    {
        $active = count(array_filter($rows, static function (array $row): bool {
            return $row['active'] === true || $row['active'] === 't';
        }));
        return ['Servicios activos' => $active . ' de ' . count($rows)];
    }
}
