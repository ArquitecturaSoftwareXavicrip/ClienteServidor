<?php

/**
 * Modelo de Casilleros (lockers) y su asignación a miembros
 * Se ejecuta en el SERVIDOR.
 */

require_once __DIR__ . '/BaseModel.php';

class Locker extends BaseModel
{
    public const ZONES = ['men' => 'Vestidor hombres', 'women' => 'Vestidor mujeres', 'mixed' => 'Zona mixta'];
    public const SIZES = ['small' => 'Pequeño', 'medium' => 'Mediano', 'large' => 'Grande'];
    public const STATUSES = ['available' => 'Disponible', 'occupied' => 'Ocupado', 'maintenance' => 'Mantenimiento'];

    protected function table(): string
    {
        return 'lockers';
    }

    public function columns(): array
    {
        return ['number', 'zone', 'size', 'status', 'member_id', 'assigned_until', 'monthly_fee'];
    }

    protected function listSql(): string
    {
        return 'SELECT l.*, m.name AS member_name FROM lockers l
                LEFT JOIN members m ON m.id = l.member_id
                ORDER BY l.number';
    }
}
