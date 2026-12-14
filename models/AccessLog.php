<?php

/**
 * Modelo de Accesos al gimnasio (bitácora de entradas y salidas)
 * Se ejecuta en el SERVIDOR. La hora la pone el SERVIDOR de base de datos (DEFAULT CURRENT_TIMESTAMP),
 * nunca el CLIENTE.
 */

require_once __DIR__ . '/BaseModel.php';

class AccessLog extends BaseModel
{
    public const TYPES = ['entry' => 'Entrada', 'exit' => 'Salida'];
    public const METHODS = ['card' => 'Tarjeta', 'qr' => 'Código QR', 'manual' => 'Manual (recepción)'];

    protected function table(): string
    {
        return 'access_logs';
    }

    public function columns(): array
    {
        return ['member_id', 'access_type', 'method', 'notes'];
    }

    protected function listSql(): string
    {
        return "SELECT a.*, m.name AS member_name,
                       to_char(a.access_time, 'YYYY-MM-DD HH24:MI:SS') AS access_time_text
                FROM access_logs a
                JOIN members m ON m.id = a.member_id
                ORDER BY a.access_time DESC, a.id DESC
                LIMIT 200";
    }

    /** Último tipo de acceso registrado de un miembro ('entry', 'exit' o null si nunca entró) */
    public function lastTypeForMember(int $memberId): ?string
    {
        $stmt = $this->db->prepare('SELECT access_type FROM access_logs WHERE member_id = :member_id
                                    ORDER BY access_time DESC, id DESC LIMIT 1');
        $stmt->execute([':member_id' => $memberId]);
        $type = $stmt->fetchColumn();
        return $type === false ? null : (string) $type;
    }

    /** Miembros que están dentro del gimnasio ahora (su último registro es una entrada) */
    public function countInside(): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM (
                                        SELECT DISTINCT ON (member_id) access_type FROM access_logs
                                        ORDER BY member_id, access_time DESC, id DESC
                                    ) ultimo WHERE access_type = 'entry'");
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }
}
