<?php

/**
 * Controlador del módulo Gestionar Productos del gimnasio
 *
 * SERVIDOR: reglas de negocio:
 * - El SKU es único y tiene formato AAA-000.
 * - Stock y stock mínimo son enteros >= 0; el estado del inventario lo calcula el SERVIDOR.
 */

require_once __DIR__ . '/BaseCrudController.php';
require_once __DIR__ . '/../models/Product.php';

class ProductController extends BaseCrudController
{
    /** @var Product */
    private $productModel;

    public function __construct()
    {
        $this->productModel = new Product();
    }

    protected function module(): string
    {
        return 'product';
    }

    protected function title(): string
    {
        return 'Gestionar Productos del Gimnasio';
    }

    protected function singular(): string
    {
        return 'producto';
    }

    protected function model(): BaseModel
    {
        return $this->productModel;
    }

    protected function fields(): array
    {
        return [
            'sku' => [
                'label' => 'SKU', 'type' => 'text', 'required' => true, 'max' => 20,
                'pattern' => '/^[A-Z]{3}-[0-9]{3}$/', 'patternMessage' => 'formato AAA-000 (p. ej. SUP-001)'
            ],
            'name' => ['label' => 'Nombre', 'type' => 'text', 'required' => true, 'max' => 100],
            'category' => [
                'label' => 'Categoría',
                'type' => 'select',
                'required' => true,
                'options' => Product::CATEGORIES,
            ],
            'price' => ['label' => 'Precio (USD)', 'type' => 'decimal', 'required' => true, 'min' => 0, 'max' => 5000],
            'stock' => ['label' => 'Stock', 'type' => 'int', 'required' => true, 'min' => 0, 'max' => 100000],
            'min_stock' => [
                'label' => 'Stock mínimo',
                'type' => 'int',
                'required' => true,
                'min' => 0,
                'max' => 10000,
                'default' => '5',
            ],
            'active' => ['label' => 'A la venta', 'type' => 'bool', 'default' => '1'],
        ];
    }

    protected function listColumns(): array
    {
        return [
            'sku' => 'SKU',
            'name' => 'Producto',
            'category' => 'Categoría',
            'price' => 'Precio (USD)',
            'stock' => 'Stock',
            'stock_badge' => 'Inventario',
            'active' => 'A la venta',
        ];
    }

    protected function businessRules(array $data, array $errors, ?int $id): array
    {
        if (!isset($errors['sku']) && $this->productModel->existsWhere('sku', $data['sku'], $id)) {
            $errors['sku'] = 'Ya existe un producto con ese SKU';
        }
        return $errors;
    }

    /** SERVIDOR: calcula el estado del inventario (la vista solo lo muestra) */
    protected function decorate(array $row): array
    {
        $stock = (int) $row['stock'];
        $min = (int) $row['min_stock'];
        if ($stock === 0) {
            $row['stock_badge'] = ['text' => 'Agotado', 'badge' => 'over'];
        } elseif ($stock <= $min) {
            $row['stock_badge'] = ['text' => 'Stock bajo', 'badge' => 'under'];
        } else {
            $row['stock_badge'] = ['text' => 'Normal', 'badge' => 'ok'];
        }
        return $row;
    }

    protected function summary(array $rows): array
    {
        $low = 0;
        $value = 0.0;
        foreach ($rows as $row) {
            if ((int) $row['stock'] <= (int) $row['min_stock']) {
                $low++;
            }
            $value += (float) $row['price'] * (int) $row['stock'];
        }
        return [
            'Productos' => (string) count($rows),
            'Con stock bajo o agotados' => (string) $low,
            'Valor del inventario' => '$' . number_format($value, 2),
        ];
    }
}
