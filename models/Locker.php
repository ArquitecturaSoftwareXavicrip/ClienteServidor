<?php
/**
 * Modelo de Casillero
 *
 * Capa de acceso a datos para los casilleros del gimnasio.
 * Se ejecuta en el SERVIDOR y se comunica con PostgreSQL mediante prepared statements PDO.
 */

require_once __DIR__ . '/../config/database.php';

class Locker
{
    /** @var array<int, string> */
    public const LOCATIONS = [
        'Zona A',
        'Zona B',
        'Vestidor Hombres',
        'Vestidor Mujeres',
        'Planta Alta',
    ];

    /** @var array<string, string> */
    public const STATUSES = [
        'available' => 'Disponible',
        'occupied' => 'Ocupado',
        'maintenance' => 'Mantenimiento',
    ];

    /** Estados que se pueden elegir manualmente (la ocupación solo ocurre al asignar). */
    public const EDITABLE_STATUSES = ['available', 'maintenance'];

    /** SQLSTATE de violación de unicidad en PostgreSQL. */
    private const UNIQUE_VIOLATION = '23505';

    private PDO $db;

    public function __construct()
    {
        $database = Database::getInstance();
        $this->db = $database->getConnection();
    }

    /**
     * Obtiene los casilleros desde el SERVIDOR aplicando filtros opcionales.
     *
     * @param array<string, mixed> $filters Filtros opcionales (status, location, member_id)
     * @return array<int, array<string, mixed>>
     */
    public function getAll(array $filters = []): array
    {
        $sql = "SELECT l.*, m.name AS member_name
                FROM lockers l
                LEFT JOIN members m ON l.member_id = m.id";

        $conditions = [];
        $params = [];

        if (!empty($filters['status'])) {
            $conditions[] = 'l.status = :status';
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['location'])) {
            $conditions[] = 'l.location = :location';
            $params['location'] = $filters['location'];
        }

        if (!empty($filters['member_id'])) {
            $conditions[] = 'l.member_id = :member_id';
            $params['member_id'] = (int) $filters['member_id'];
        }

        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY l.location ASC, l.locker_number ASC, l.id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Obtiene un casillero por ID.
     *
     * @param int $id
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $stmt = $this->db->prepare(
            "SELECT l.*, m.name AS member_name
             FROM lockers l
             LEFT JOIN members m ON l.member_id = m.id
             WHERE l.id = :id"
        );
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Indica si ya existe un casillero con ese número (sin distinguir mayúsculas).
     *
     * @param string $number
     * @param int|null $excludeId ID a excluir (edición)
     * @return bool
     */
    public function numberExists(string $number, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM lockers WHERE LOWER(locker_number) = LOWER(:number)';
        $params = ['number' => $number];

        if ($excludeId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Miembros activos que aún no tienen casillero asignado.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAssignableMembers(): array
    {
        $stmt = $this->db->prepare(
            "SELECT m.id, m.name, m.email
             FROM members m
             LEFT JOIN lockers l ON l.member_id = m.id
             WHERE m.status = 'active' AND l.id IS NULL
             ORDER BY m.name ASC"
        );
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Casillero actualmente asignado a un miembro, si existe.
     *
     * @param int $memberId
     * @return array<string, mixed>|false
     */
    public function getByMemberId(int $memberId)
    {
        $stmt = $this->db->prepare('SELECT * FROM lockers WHERE member_id = :member_id LIMIT 1');
        $stmt->execute(['member_id' => $memberId]);

        return $stmt->fetch();
    }

    /**
     * Crea un casillero. Devuelve el ID, o 0 si el número ya existe (condición de carrera).
     *
     * @param array<string, mixed> $data locker_number, location, status
     * @return int
     */
    public function create(array $data): int
    {
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO lockers (locker_number, location, status)
                 VALUES (:locker_number, :location, :status)"
            );
            $stmt->execute([
                'locker_number' => $data['locker_number'],
                'location' => $data['location'],
                'status' => $data['status'],
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === self::UNIQUE_VIOLATION) {
                return 0;
            }
            throw $e;
        }

        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza número, ubicación y estado. Un casillero ocupado conserva su estado.
     *
     * @param int $id
     * @param array<string, mixed> $data locker_number, location, status
     * @return bool False si el número ya existe (condición de carrera) o no se afectó ninguna fila
     */
    public function update(int $id, array $data): bool
    {
        try {
            $stmt = $this->db->prepare(
                "UPDATE lockers
                 SET locker_number = :locker_number,
                     location = :location,
                     status = CASE WHEN status = 'occupied' THEN status ELSE CAST(:status AS VARCHAR) END
                 WHERE id = :id"
            );
            $stmt->execute([
                'id' => $id,
                'locker_number' => $data['locker_number'],
                'location' => $data['location'],
                'status' => $data['status'],
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === self::UNIQUE_VIOLATION) {
                return false;
            }
            throw $e;
        }

        return $stmt->rowCount() === 1;
    }

    /**
     * Asigna un casillero disponible a un miembro de forma atómica.
     *
     * @param int $id
     * @param int $memberId
     * @return bool True solo si el casillero estaba disponible y quedó asignado
     */
    public function assign(int $id, int $memberId): bool
    {
        try {
            $stmt = $this->db->prepare(
                "UPDATE lockers
                 SET status = 'occupied', member_id = :member_id, assigned_at = CURRENT_DATE
                 WHERE id = :id AND status = 'available'"
            );
            $stmt->execute(['id' => $id, 'member_id' => $memberId]);
        } catch (PDOException $e) {
            if ($e->getCode() === self::UNIQUE_VIOLATION) {
                return false;
            }
            throw $e;
        }

        return $stmt->rowCount() === 1;
    }

    /**
     * Libera un casillero ocupado de forma atómica.
     *
     * @param int $id
     * @return bool True solo si estaba ocupado
     */
    public function release(int $id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE lockers
             SET status = 'available', member_id = NULL, assigned_at = NULL
             WHERE id = :id AND status = 'occupied'"
        );
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() === 1;
    }

    /**
     * Elimina un casillero que no esté ocupado.
     *
     * @param int $id
     * @return bool True solo si se eliminó
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM lockers WHERE id = :id AND status <> 'occupied'");
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() === 1;
    }
}
