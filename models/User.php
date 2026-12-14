<?php

/**
 * Modelo de Usuario (SERVIDOR): usuarios del sistema, roles y bitácora de inicios de sesión.
 * Las contraseñas se guardan solo como hash (password_hash).
 */

require_once __DIR__ . '/../config/database.php';

class User
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAll()
    {
        $stmt = $this->db->prepare(
            'SELECT id, username, full_name, role, active, must_change_password, last_login_at, created_at
             FROM users ORDER BY active DESC, username'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare(
            'SELECT id, username, full_name, role, active, must_change_password, token_version, last_login_at
             FROM users WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /** Usuario con su hash, solo para verificar la contraseña */
    public function findForLogin($username)
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE lower(username) = lower(:username)');
        $stmt->execute(['username' => $username]);
        return $stmt->fetch();
    }

    public function create(array $data)
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (username, full_name, password_hash, role, must_change_password)
             VALUES (:username, :full_name, :password_hash, :role, TRUE) RETURNING id'
        );
        try {
            $stmt->execute([
                'username' => $data['username'],
                'full_name' => $data['full_name'],
                'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
                'role' => $data['role'],
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23505') {
                throw new DomainException('Ya existe un usuario con ese nombre');
            }
            throw $e;
        }
        return (int) $stmt->fetchColumn();
    }

    /**
     * Actualiza nombre, rol y estado (y la contraseña si viene una nueva).
     * Nunca deja el sistema sin un administrador activo.
     */
    public function update($id, array $data)
    {
        $this->db->beginTransaction();
        try {
            // Bloquea las filas de administradores para que dos cambios simultáneos no los quiten a todos
            $this->db->query("SELECT id FROM users WHERE role = 'admin' FOR UPDATE");
            $stmt = $this->db->prepare(
                'UPDATE users SET full_name = :full_name, role = :role, active = :active WHERE id = :id'
            );
            $stmt->execute([
                'id' => $id, 'full_name' => $data['full_name'], 'role' => $data['role'],
                'active' => $data['active'] ? 'true' : 'false',
            ]);
            if (($data['password'] ?? '') !== '') {
                $this->setPassword($id, $data['password'], true);
            }
            if ((int) $this->db->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND active")->fetchColumn() === 0) {
                throw new DomainException('Debe quedar al menos un administrador activo');
            }
            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function setPassword($id, $password, $mustChange)
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET password_hash = :hash, must_change_password = :must, token_version = token_version + 1
             WHERE id = :id'
        );
        $stmt->execute([
            'id' => $id,
            'hash' => password_hash($password, PASSWORD_DEFAULT),
            'must' => $mustChange ? 'true' : 'false',
        ]);
    }

    /** Invalida todos los tokens emitidos para el usuario (cierre de sesión) */
    public function revokeTokens($id)
    {
        $stmt = $this->db->prepare('UPDATE users SET token_version = token_version + 1 WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function verifyPassword($id, $password)
    {
        $stmt = $this->db->prepare('SELECT password_hash FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $hash = $stmt->fetchColumn();
        return $hash !== false && password_verify($password, $hash);
    }

    public function touchLogin($id)
    {
        $stmt = $this->db->prepare('UPDATE users SET last_login_at = CURRENT_TIMESTAMP WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /** Intentos fallidos recientes de un nombre de usuario (para bloquear fuerza bruta) */
    public function recentFailures($username, $minutes)
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM access_logs
             WHERE lower(username) = lower(:username) AND NOT success
               AND created_at > CURRENT_TIMESTAMP - CAST(:minutes AS INTEGER) * INTERVAL '1 minute'"
        );
        $stmt->execute(['username' => $username, 'minutes' => $minutes]);
        return (int) $stmt->fetchColumn();
    }

    public function logAttempt($userId, $username, $success, $reason, $ip)
    {
        $stmt = $this->db->prepare(
            'INSERT INTO access_logs (user_id, username, success, reason, ip)
             VALUES (:user_id, :username, :success, :reason, :ip)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'username' => substr($username, 0, 50),
            'success' => $success ? 'true' : 'false',
            'reason' => $reason,
            'ip' => $ip === null ? null : substr($ip, 0, 45),
        ]);
    }

    public function getAccessLog($limit = 30)
    {
        $stmt = $this->db->prepare('SELECT * FROM access_logs ORDER BY created_at DESC, id DESC LIMIT :limit');
        $stmt->bindValue('limit', (int) $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
