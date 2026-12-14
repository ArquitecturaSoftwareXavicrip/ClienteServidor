<?php

/**
 * Modelo de Producto (SERVIDOR): inventario de productos del gimnasio y sus ventas.
 * La venta descuenta el stock en la misma transacción y nunca lo deja negativo.
 */

require_once __DIR__ . '/../config/database.php';

class Product
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAll($category = '')
    {
        $sql = 'SELECT * FROM products';
        $params = [];
        if ($category !== '') {
            $sql .= ' WHERE category = :category';
            $params['category'] = $category;
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY category, name');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getForSale()
    {
        $stmt = $this->db->prepare('SELECT id, name, price, stock FROM products WHERE active AND stock > 0 ORDER BY name');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare('SELECT * FROM products WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function create(array $data)
    {
        $stmt = $this->db->prepare(
            'INSERT INTO products (name, category, price, stock, min_stock, description, active)
             VALUES (:name, :category, :price, :stock, :min_stock, :description, :active) RETURNING id'
        );
        $this->save($stmt, $data);
        return (int) $stmt->fetchColumn();
    }

    /** El stock no se edita aquí: solo cambia con ventas y reposiciones */
    public function update($id, array $data)
    {
        unset($data['stock']);
        $stmt = $this->db->prepare(
            'UPDATE products SET name = :name, category = :category, price = :price, min_stock = :min_stock,
                 description = :description, active = :active
             WHERE id = :id'
        );
        $this->save($stmt, $data + ['id' => $id]);
    }

    public function delete($id)
    {
        $stmt = $this->db->prepare('DELETE FROM products WHERE id = :id');
        try {
            $stmt->execute(['id' => $id]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23503') {
                throw new DomainException('No se puede eliminar: el producto tiene ventas. Desactívelo.');
            }
            throw $e;
        }
    }

    public function restock($id, $quantity)
    {
        $stmt = $this->db->prepare('UPDATE products SET stock = stock + :quantity WHERE id = :id');
        $stmt->execute(['id' => $id, 'quantity' => $quantity]);
    }

    /**
     * Vende un producto: descuenta stock y registra la venta con el precio del catálogo.
     *
     * @return float total de la venta
     */
    public function sell($productId, $memberId, $quantity)
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'UPDATE products SET stock = stock - :quantity
                 WHERE id = :id AND active AND stock >= :same_quantity RETURNING price'
            );
            $stmt->execute(['id' => $productId, 'quantity' => $quantity, 'same_quantity' => $quantity]);
            $price = $stmt->fetchColumn();
            if ($price === false) {
                throw new DomainException('Stock insuficiente o producto inactivo');
            }

            $sale = $this->db->prepare(
                'INSERT INTO product_sales (product_id, member_id, quantity, unit_price)
                 VALUES (:product, :member, :quantity, :price)'
            );
            $sale->execute(['product' => $productId, 'member' => $memberId, 'quantity' => $quantity, 'price' => $price]);
            $this->db->commit();
        } catch (PDOException $e) {
            $this->db->rollBack();
            if ($e->getCode() === '23503') {
                throw new DomainException('El miembro no existe');
            }
            throw $e;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
        return round((float) $price * $quantity, 2);
    }

    public function getSalesByDate($date)
    {
        $stmt = $this->db->prepare(
            'SELECT s.*, p.name AS product_name, m.name AS member_name, s.quantity * s.unit_price AS total
             FROM product_sales s
             JOIN products p ON p.id = s.product_id
             LEFT JOIN members m ON m.id = s.member_id
             WHERE s.sold_at >= CAST(:date AS DATE) AND s.sold_at < CAST(:same_date AS DATE) + 1
             ORDER BY s.sold_at DESC'
        );
        $stmt->execute(['date' => $date, 'same_date' => $date]);
        return $stmt->fetchAll();
    }

    private function save(PDOStatement $stmt, array $params)
    {
        $params['active'] = $params['active'] ? 'true' : 'false';
        try {
            $stmt->execute($params);
        } catch (PDOException $e) {
            if ($e->getCode() === '23505') {
                throw new DomainException('Ya existe un producto con ese nombre');
            }
            throw $e;
        }
    }
}
