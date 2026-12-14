<?php

/**
 * Modelo de Servicios del gimnasio (entrenamiento personal, spa, nutrición...)
 * Se ejecuta en el SERVIDOR.
 */

require_once __DIR__ . '/BaseModel.php';

class Service extends BaseModel
{
    /** Deben coincidir con el CHECK de la tabla gym_services */
    public const CATEGORIES = [
        'training' => 'Entrenamiento',
        'wellness' => 'Bienestar / Spa',
        'nutrition' => 'Nutrición',
        'evaluation' => 'Evaluación física',
        'other' => 'Otro'
    ];

    protected function table(): string
    {
        return 'gym_services';
    }

    public function columns(): array
    {
        return ['name', 'category', 'price', 'duration_minutes', 'capacity', 'description', 'active'];
    }

    protected function listSql(): string
    {
        return 'SELECT * FROM gym_services ORDER BY active DESC, name';
    }
}
