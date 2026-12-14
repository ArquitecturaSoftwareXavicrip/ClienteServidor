<?php

/**
 * Modelo de Productos del gimnasio (suplementos, bebidas, ropa, accesorios)
 * Se ejecuta en el SERVIDOR.
 */

require_once __DIR__ . '/BaseModel.php';

class Product extends BaseModel
{
    public const CATEGORIES = [
        'supplement' => 'Suplemento',
        'drink' => 'Bebida',
        'apparel' => 'Ropa',
        'accessory' => 'Accesorio',
        'equipment' => 'Equipo'
    ];

    protected function table(): string
    {
        return 'products';
    }

    public function columns(): array
    {
        return ['sku', 'name', 'category', 'price', 'stock', 'min_stock', 'active'];
    }

    protected function listSql(): string
    {
        return 'SELECT * FROM products ORDER BY active DESC, name';
    }
}
