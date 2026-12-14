<?php

/**
 * Modelo de Casillero (SERVIDOR): casilleros del gimnasio y su alquiler a miembros.
 * La base garantiza un solo alquiler activo por casillero y por miembro.
 */

require_once __DIR__ . '/../config/database.php';

class Locker
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /** Casilleros con su alquiler activo (si lo hay) */
    public function getAll()
    {
        $stmt = $this->db->prepare(
            'SELECT l.*, r.id AS rental_id, r.start_date, r.end_date, m.name AS member_name,
                    r.end_date < CURRENT_DATE AS overdue
             FROM lockers l
             LEFT JOIN locker_rentals r ON r.locker_id = l.id AND r.released_at IS NULL
             LEFT JOIN members m ON m.id = r.member_id
             ORDER BY l.code'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Casilleros libres y fuera de mantenimiento */
    public function getAvailable()
    {
        $stmt = $this->db->prepare(
            'SELECT l.id, l.code, l.zone, l.size, l.monthly_price FROM lockers l
             WHERE NOT l.under_maintenance
               AND NOT EXISTS (SELECT 1 FROM locker_rentals r WHERE r.locker_id = l.id AND r.released_at IS NULL)
             ORDER BY l.code'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare('SELECT * FROM lockers WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function create(array $data)
    {
        $stmt = $this->db->prepare(
            'INSERT INTO lockers (code, zone, size, monthly_price, under_maintenance)
             VALUES (:code, :zone, :size, :monthly_price, :under_maintenance) RETURNING id'
        );
        $this->save($stmt, $data);
        return (int) $stmt->fetchColumn();
    }

    public function update($id, array $data)
    {
        $stmt = $this->db->prepare(
            'UPDATE lockers SET code = :code, zone = :zone, size = :size,
                 monthly_price = :monthly_price, under_maintenance = :under_maintenance
             WHERE id = :id'
        );
        $this->save($stmt, $data + ['id' => $id]);
    }

    public function delete($id)
    {
        $stmt = $this->db->prepare('DELETE FROM lockers WHERE id = :id');
        try {
            $stmt->execute(['id' => $id]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23503') {
                throw new DomainException('No se puede eliminar: el casillero tiene historial de alquileres');
            }
            throw $e;
        }
    }

    /** Alquila un casillero libre a un miembro activo */
    public function rent($lockerId, $memberId, $start, $end)
    {
        $stmt = $this->db->prepare(
            "INSERT INTO locker_rentals (locker_id, member_id, start_date, end_date)
             SELECT l.id, m.id, :start, :end FROM lockers l, members m
             WHERE l.id = :locker AND NOT l.under_maintenance AND m.id = :member AND m.status = 'active'"
        );
        try {
            $stmt->execute(['locker' => $lockerId, 'member' => $memberId, 'start' => $start, 'end' => $end]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23505') {
                throw new DomainException(strpos($e->getMessage(), 'one_active_member') !== false
                    ? 'El miembro ya tiene un casillero alquilado'
                    : 'El casillero ya está ocupado');
            }
            throw $e;
        }
        if ($stmt->rowCount() === 0) {
            throw new DomainException('El casillero está en mantenimiento o el miembro no está activo');
        }
    }

    /** Libera el casillero: el alquiler queda en el historial */
    public function release($lockerId)
    {
        $stmt = $this->db->prepare(
            'UPDATE locker_rentals SET released_at = GREATEST(start_date, CURRENT_DATE)
             WHERE locker_id = :locker AND released_at IS NULL'
        );
        $stmt->execute(['locker' => $lockerId]);
        return $stmt->rowCount() > 0;
    }

    public function getHistory($limit = 20)
    {
        $stmt = $this->db->prepare(
            'SELECT r.*, l.code, m.name AS member_name FROM locker_rentals r
             JOIN lockers l ON l.id = r.locker_id JOIN members m ON m.id = r.member_id
             WHERE r.released_at IS NOT NULL ORDER BY r.released_at DESC, r.id DESC LIMIT :limit'
        );
        $stmt->bindValue('limit', (int) $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    private function save(PDOStatement $stmt, array $params)
    {
        $params['under_maintenance'] = $params['under_maintenance'] ? 'true' : 'false';
        try {
            $stmt->execute($params);
        } catch (PDOException $e) {
            if ($e->getCode() === '23505') {
                throw new DomainException('Ya existe un casillero con ese código');
            }
            throw $e;
        }
    }
}
