<?php
/**
 * Modelo de Servicio del Gimnasio
 *
 * Representa la capa de acceso a datos para el catálogo de servicios adicionales.
 * Se ejecuta en el SERVIDOR y se comunica con PostgreSQL mediante prepared statements PDO.
 */

require_once __DIR__ . '/../config/database.php';

class Service
{
    /** @var array<int, string> */
    public const CATEGORIES = [
        'Entrenamiento Personal',
        'Nutrición',
        'Fisioterapia',
        'Bienestar y Spa',
        'Evaluación Física',
        'Otros',
    ];

    /** @var array<string, string> */
    public const STATUSES = [
        'available' => 'Disponible',
        'unavailable' => 'No disponible',
    ];

    private PDO $db;

    public function __construct()
    {
        $database = Database::getInstance();
        $this->db = $database->getConnection();
    }

    /**
     * Obtiene el catálogo de servicios desde el SERVIDOR aplicando filtros opcionales.
     *
     * @param array<string, mixed> $filters Filtros opcionales (category, status, search)
     * @return array<int, array<string, mixed>> Lista de servicios con conteo de contrataciones
     */
    public function getAll(array $filters = []): array
    {
        $sql = "SELECT s.*, COALESCE(rc.request_count, 0) AS request_count
                FROM services s
                LEFT JOIN (
                    SELECT service_id, COUNT(*) AS request_count
                    FROM service_requests
                    GROUP BY service_id
                ) rc ON rc.service_id = s.id";

        $conditions = [];
        $params = [];

        if (!empty($filters['category'])) {
            $conditions[] = 's.category = :category';
            $params['category'] = $filters['category'];
        }

        if (!empty($filters['status'])) {
            $conditions[] = 's.status = :status';
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['search'])) {
            $conditions[] = "(s.name ILIKE :search_name OR COALESCE(s.specialist, '') ILIKE :search_specialist)";
            $likeTerm = '%' . (string) $filters['search'] . '%';
            $params['search_name'] = $likeTerm;
            $params['search_specialist'] = $likeTerm;
        }

        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY s.created_at DESC, s.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Obtiene un servicio por su ID desde el SERVIDOR.
     *
     * @param int $id ID del servicio
     * @return array<string, mixed>|false Datos del servicio o false si no existe
     */
    public function getById(int $id)
    {
        $sql = "SELECT s.*, COALESCE(rc.request_count, 0) AS request_count
                FROM services s
                LEFT JOIN (
                    SELECT service_id, COUNT(*) AS request_count
                    FROM service_requests
                    GROUP BY service_id
                ) rc ON rc.service_id = s.id
                WHERE s.id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Verifica si ya existe un servicio con el mismo nombre (sin distinguir mayúsculas).
     *
     * @param string $name Nombre a validar
     * @param int|null $excludeId ID a excluir en edición
     * @return bool True si el nombre ya está registrado
     */
    public function nameExists(string $name, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM services WHERE LOWER(name) = LOWER(:name)';
        $params = ['name' => $name];

        if ($excludeId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Indica si el servicio tiene contrataciones registradas en el SERVIDOR.
     *
     * @param int $id ID del servicio
     * @return bool True si posee al menos una contratación
     */
    public function hasRequests(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM service_requests WHERE service_id = :service_id');
        $stmt->execute(['service_id' => $id]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Registra un nuevo servicio en el SERVIDOR.
     *
     * @param array<string, mixed> $data Datos validados del servicio
     * @return int ID del servicio creado
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO services (
                    name, category, price, duration_minutes, specialist, description, status
                ) VALUES (
                    :name, :category, :price, :duration_minutes, :specialist, :description, :status
                )";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'name' => $data['name'],
            'category' => $data['category'],
            'price' => $data['price'],
            'duration_minutes' => (int) $data['duration_minutes'],
            'specialist' => $data['specialist'],
            'description' => $data['description'],
            'status' => $data['status'] ?? 'available',
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza un servicio existente en el SERVIDOR.
     *
     * @param int $id ID del servicio
     * @param array<string, mixed> $data Datos validados actualizados
     * @return bool True si se actualizó correctamente
     */
    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE services
                SET name = :name,
                    category = :category,
                    price = :price,
                    duration_minutes = :duration_minutes,
                    specialist = :specialist,
                    description = :description,
                    status = :status
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'name' => $data['name'],
            'category' => $data['category'],
            'price' => $data['price'],
            'duration_minutes' => (int) $data['duration_minutes'],
            'specialist' => $data['specialist'],
            'description' => $data['description'],
            'status' => $data['status'] ?? 'available',
        ]);
    }

    /**
     * Elimina un servicio sin contrataciones del SERVIDOR.
     *
     * @param int $id ID del servicio
     * @return bool True si se eliminó correctamente
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM services WHERE id = :id');

        return $stmt->execute(['id' => $id]);
    }
}
