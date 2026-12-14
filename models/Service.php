<?php

/**
 * Modelo de Servicio (SERVIDOR): catálogo de servicios adicionales del gimnasio
 * (entrenador personal, nutricionista, sauna...) y su contratación por miembros.
 */

require_once __DIR__ . '/../config/database.php';

class Service
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /** Servicios con la cantidad de contratos vigentes hoy */
    public function getAll()
    {
        $stmt = $this->db->prepare(
            'SELECT s.*, COUNT(c.id) AS active_contracts
             FROM services s
             LEFT JOIN member_services c ON c.service_id = s.id AND CURRENT_DATE BETWEEN c.start_date AND c.end_date
             GROUP BY s.id ORDER BY s.name'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getActive()
    {
        $stmt = $this->db->prepare("SELECT id, name, price FROM services WHERE status = 'active' ORDER BY name");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare('SELECT * FROM services WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function create(array $data)
    {
        $stmt = $this->db->prepare(
            'INSERT INTO services (name, description, price, duration_minutes, status)
             VALUES (:name, :description, :price, :duration_minutes, :status) RETURNING id'
        );
        $this->run($stmt, $data);
        return (int) $stmt->fetchColumn();
    }

    public function update($id, array $data)
    {
        $stmt = $this->db->prepare(
            'UPDATE services SET name = :name, description = :description, price = :price,
                 duration_minutes = :duration_minutes, status = :status
             WHERE id = :id'
        );
        $this->run($stmt, $data + ['id' => $id]);
    }

    public function delete($id)
    {
        $stmt = $this->db->prepare('DELETE FROM services WHERE id = :id');
        try {
            $stmt->execute(['id' => $id]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23503') {
                throw new DomainException('No se puede eliminar: el servicio tiene contratos. Márquelo como inactivo.');
            }
            throw $e;
        }
    }

    /** Contratos de servicios, los más recientes primero */
    public function getContracts()
    {
        $stmt = $this->db->prepare(
            'SELECT c.*, m.name AS member_name, s.name AS service_name,
                    CURRENT_DATE BETWEEN c.start_date AND c.end_date AS is_current
             FROM member_services c
             JOIN members m ON m.id = c.member_id
             JOIN services s ON s.id = c.service_id
             ORDER BY c.end_date DESC, c.id DESC'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Contrata un servicio activo; el precio se toma del catálogo en el SERVIDOR */
    public function contract($memberId, $serviceId, $start, $end)
    {
        $stmt = $this->db->prepare(
            "INSERT INTO member_services (member_id, service_id, start_date, end_date, price)
             SELECT m.id, s.id, :start, :end, s.price
             FROM members m, services s
             WHERE m.id = :member AND m.status = 'active' AND s.id = :service AND s.status = 'active'"
        );
        try {
            $stmt->execute(['member' => $memberId, 'service' => $serviceId, 'start' => $start, 'end' => $end]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23P01') {
                throw new DomainException('El miembro ya tiene ese servicio contratado en esas fechas');
            }
            throw $e;
        }
        if ($stmt->rowCount() === 0) {
            throw new DomainException('El miembro o el servicio no existen o no están activos');
        }
    }

    public function cancelContract($id)
    {
        $stmt = $this->db->prepare('DELETE FROM member_services WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    private function run(PDOStatement $stmt, array $params)
    {
        try {
            $stmt->execute($params);
        } catch (PDOException $e) {
            if ($e->getCode() === '23505') {
                throw new DomainException('Ya existe un servicio con ese nombre');
            }
            throw $e;
        }
    }
}
