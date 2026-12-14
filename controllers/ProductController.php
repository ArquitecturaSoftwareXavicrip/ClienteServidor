<?php

/**
 * Controlador de Productos (SERVIDOR): inventario, reposición y ventas de productos del gimnasio.
 * Toda modificación llega por POST con token CSRF.
 */

require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Member.php';
require_once __DIR__ . '/SecureController.php';

class ProductController extends SecureController
{
    public const CATEGORIES = [
        'suplementos' => 'Suplementos',
        'bebidas' => 'Bebidas',
        'snacks' => 'Snacks',
        'accesorios' => 'Accesorios',
        'ropa' => 'Ropa',
    ];

    private const LIST_URL = '/index.php?controller=product&action=index';
    private const SALES_URL = '/index.php?controller=product&action=sales';

    private $productModel;

    public function __construct()
    {
        parent::__construct();
        $this->productModel = new Product();
    }

    public function index()
    {
        $this->showIndex([]);
    }

    public function create()
    {
        $this->showForm(null, ['active' => true, 'min_stock' => 5, 'stock' => 0], []);
    }

    public function store()
    {
        $this->requireValidPost();
        [$data, $errors] = self::readProduct($_POST, true);
        if (!$errors) {
            try {
                $this->productModel->create($data);
                $this->redirect(self::LIST_URL . '&success=created');
            } catch (DomainException $e) {
                $errors['name'] = $e->getMessage();
            }
        }
        $this->showForm(null, $_POST, $errors);
    }

    public function edit()
    {
        $product = $this->findProduct($_GET['id'] ?? null);
        $this->showForm($product, $product, []);
    }

    public function update()
    {
        $this->requireValidPost();
        $product = $this->findProduct($_POST['id'] ?? null);
        [$data, $errors] = self::readProduct($_POST, false);
        if (!$errors) {
            try {
                $this->productModel->update($product['id'], $data);
                $this->redirect(self::LIST_URL . '&success=updated');
            } catch (DomainException $e) {
                $errors['name'] = $e->getMessage();
            }
        }
        $this->showForm($product, $_POST + ['stock' => $product['stock']], $errors);
    }

    public function delete()
    {
        $this->requireValidPost();
        $product = $this->findProduct($_POST['id'] ?? null);
        try {
            $this->productModel->delete($product['id']);
        } catch (DomainException $e) {
            $this->showIndex([$e->getMessage()]);
            return;
        }
        $this->redirect(self::LIST_URL . '&success=deleted');
    }

    public function restock()
    {
        $this->requireValidPost();
        $product = $this->findProduct($_POST['id'] ?? null);
        $quantity = self::toInt($_POST['quantity'] ?? null, 1, 10000);
        if ($quantity === null) {
            $this->showIndex(['La cantidad a reponer debe estar entre 1 y 10000']);
            return;
        }
        $this->productModel->restock($product['id'], $quantity);
        $this->redirect(self::LIST_URL . '&success=updated');
    }

    public function sales()
    {
        $date = self::isDate($_GET['date'] ?? null) ? $_GET['date'] : date('Y-m-d');
        $this->showSales($date, [], []);
    }

    public function sell()
    {
        $this->requireValidPost();
        $errors = self::validateSale($_POST);
        if (!$errors) {
            $memberId = ($_POST['member_id'] ?? '') === '' ? null : (int) $_POST['member_id'];
            try {
                $this->productModel->sell((int) $_POST['product_id'], $memberId, (int) $_POST['quantity']);
                $this->redirect(self::SALES_URL . '&success=created');
            } catch (DomainException $e) {
                $errors[] = $e->getMessage();
            }
        }
        $this->showSales(date('Y-m-d'), array_values($errors), $_POST);
    }

    public static function readProduct(array $input, $withStock)
    {
        $errors = [];
        if (!self::isText($input['name'] ?? null, 100)) {
            $errors['name'] = 'El nombre es requerido (máximo 100 caracteres)';
        }
        if (!is_string($input['category'] ?? null) || !isset(self::CATEGORIES[$input['category']])) {
            $errors['category'] = 'Seleccione una categoría válida';
        }
        $price = self::toMoney($input['price'] ?? null, 0, 10000);
        if ($price === null) {
            $errors['price'] = 'El precio debe ser un monto entre 0 y 10000';
        }
        $stock = 0;
        if ($withStock) {
            $stock = self::toInt($input['stock'] ?? null, 0, 100000);
            if ($stock === null) {
                $errors['stock'] = 'El stock inicial debe estar entre 0 y 100000';
            }
        }
        $minStock = self::toInt($input['min_stock'] ?? null, 0, 10000);
        if ($minStock === null) {
            $errors['min_stock'] = 'El stock mínimo debe estar entre 0 y 10000';
        }
        $description = self::optionalText($input['description'] ?? null, 500);
        if ($description === false) {
            $errors['description'] = 'La descripción admite hasta 500 caracteres';
        }
        if ($errors) {
            return [null, $errors];
        }
        return [[
            'name' => trim($input['name']),
            'category' => $input['category'],
            'price' => $price,
            'stock' => $stock,
            'min_stock' => $minStock,
            'description' => $description,
            'active' => !empty($input['active']),
        ], []];
    }

    public static function validateSale(array $input)
    {
        $errors = [];
        if (self::toInt($input['product_id'] ?? null, 1, self::MAX_ID) === null) {
            $errors['product_id'] = 'Seleccione un producto';
        }
        if (self::toInt($input['quantity'] ?? null, 1, 1000) === null) {
            $errors['quantity'] = 'La cantidad debe estar entre 1 y 1000';
        }
        if (($input['member_id'] ?? '') !== '' && self::toInt($input['member_id'], 1, self::MAX_ID) === null) {
            $errors['member_id'] = 'El miembro no es válido';
        }
        return $errors;
    }

    private function findProduct($id)
    {
        $id = self::toInt($id, 1, self::MAX_ID);
        $product = $id === null ? false : $this->productModel->getById($id);
        if (!$product) {
            $this->redirect(self::LIST_URL . '&error=not_found');
        }
        return $product;
    }

    private function showIndex(array $errors)
    {
        $category = is_string($_GET['category'] ?? null) && isset(self::CATEGORIES[$_GET['category']]) ? $_GET['category'] : '';
        $products = $this->productModel->getAll($category);
        require_once __DIR__ . '/../views/products/index.php';
    }

    private function showForm($product, array $old, array $errors)
    {
        $old = array_filter($old, 'is_scalar');
        require_once __DIR__ . '/../views/products/form.php';
    }

    private function showSales($date, array $errors, array $old)
    {
        $products = $this->productModel->getForSale();
        $sales = $this->productModel->getSalesByDate($date);
        $total = array_sum(array_map('floatval', array_column($sales, 'total')));
        $members = (new Member())->getActive();
        $old = array_filter($old, 'is_scalar');
        require_once __DIR__ . '/../views/products/sales.php';
    }
}
