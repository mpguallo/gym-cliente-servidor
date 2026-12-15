<?php
/**
 * Modelo de Usuario: cuentas con acceso al sistema (administrador / recepcionista).
 * Todas las consultas usan sentencias preparadas.
 */

require_once __DIR__ . '/../config/database.php';

class User {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAll() {
        return $this->db->query("SELECT id, name, email, role, status, created_at FROM users ORDER BY role, name")->fetchAll();
    }

    public function findById($id) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function findByEmail($email) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE lower(email) = lower(:email)");
        $stmt->execute(['email' => $email]);
        return $stmt->fetch();
    }

    public function emailExists($email, $excludeId = null) {
        $sql = "SELECT COUNT(*) FROM users WHERE lower(email) = lower(:email)";
        $params = ['email' => $email];
        if ($excludeId !== null) {
            $sql .= " AND id <> :id";
            $params['id'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Administradores activos, sin contar a $excludeId (para no dejar el sistema sin admin). */
    public function otherActiveAdmins($excludeId) {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'active' AND id <> :id");
        $stmt->execute(['id' => $excludeId]);
        return (int) $stmt->fetchColumn();
    }

    public function create($data) {
        $stmt = $this->db->prepare(
            "INSERT INTO users (name, email, password_hash, role, status)
             VALUES (:name, :email, :hash, :role, :status) RETURNING id"
        );
        $stmt->execute([
            'name' => $data['name'],
            'email' => $data['email'],
            'hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            'role' => $data['role'],
            'status' => $data['status'],
        ]);
        return (int) $stmt->fetchColumn();
    }

    /** Actualiza datos; la contraseña solo cambia si se envía una nueva. */
    public function update($id, $data) {
        $sql = "UPDATE users SET name = :name, email = :email, role = :role, status = :status";
        $params = ['id' => $id, 'name' => $data['name'], 'email' => $data['email'], 'role' => $data['role'], 'status' => $data['status']];
        if (!empty($data['password'])) {
            $sql .= ", password_hash = :hash";
            $params['hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        $stmt = $this->db->prepare($sql . " WHERE id = :id");
        return $stmt->execute($params);
    }

    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM users WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
