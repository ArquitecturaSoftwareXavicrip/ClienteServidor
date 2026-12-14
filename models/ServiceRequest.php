<?php
/**
 * Modelo de Contratación de Servicio
 *
 * Representa la capa de acceso a datos para las solicitudes o contrataciones de servicios
 * realizadas por los miembros del gimnasio. Se ejecuta en el SERVIDOR mediante PDO.
 */

require_once __DIR__ . '/../config/database.php';

class ServiceRequest
{
    /** @var array<string, string> */
    public const STATUSES = [
        'pending' => 'Pendiente',
        'confirmed' => 'Confirmada',
        'completed' => 'Completada',
        'cancelled' => 'Cancelada',
    ];

    private PDO $db;

    public function __construct()
    {
        $database = Database::getInstance();
        $this->db = $database->getConnection();
    }

    /**
     * Obtiene las contrataciones de un servicio ordenadas por fecha más reciente.
     *
     * @param int $serviceId ID del servicio
     * @return array<int, array<string, mixed>> Lista de contrataciones con datos del miembro
     */
    public function getByServiceId(int $serviceId): array
    {
        $sql = "SELECT sr.*, m.name AS member_name, m.email AS member_email
                FROM service_requests sr
                INNER JOIN members m ON sr.member_id = m.id
                WHERE sr.service_id = :service_id
                ORDER BY sr.service_date DESC, sr.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['service_id' => $serviceId]);

        return $stmt->fetchAll();
    }

    /**
     * Obtiene una contratación por su ID desde el SERVIDOR.
     *
     * @param int $id ID de la contratación
     * @return array<string, mixed>|false Datos de la contratación o false si no existe
     */
    public function getById(int $id)
    {
        $sql = "SELECT sr.*, m.name AS member_name, m.email AS member_email
                FROM service_requests sr
                INNER JOIN members m ON sr.member_id = m.id
                WHERE sr.id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Registra una nueva contratación de servicio en el SERVIDOR.
     *
     * @param array<string, mixed> $data Datos validados de la contratación
     * @return int ID de la contratación creada
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO service_requests (
                    service_id, member_id, service_date, agreed_amount, status, notes
                ) VALUES (
                    :service_id, :member_id, :service_date, :agreed_amount, :status, :notes
                )";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'service_id' => (int) $data['service_id'],
            'member_id' => (int) $data['member_id'],
            'service_date' => $data['service_date'],
            'agreed_amount' => $data['agreed_amount'],
            'status' => $data['status'] ?? 'pending',
            'notes' => $data['notes'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza una contratación existente en el SERVIDOR.
     *
     * @param int $id ID de la contratación
     * @param array<string, mixed> $data Datos validados actualizados
     * @return bool True si se actualizó correctamente
     */
    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE service_requests
                SET member_id = :member_id,
                    service_date = :service_date,
                    agreed_amount = :agreed_amount,
                    status = :status,
                    notes = :notes
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'member_id' => (int) $data['member_id'],
            'service_date' => $data['service_date'],
            'agreed_amount' => $data['agreed_amount'],
            'status' => $data['status'] ?? 'pending',
            'notes' => $data['notes'],
        ]);
    }

    /**
     * Elimina una contratación individual del SERVIDOR.
     *
     * @param int $id ID de la contratación
     * @return bool True si se eliminó correctamente
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM service_requests WHERE id = :id');

        return $stmt->execute(['id' => $id]);
    }
}
