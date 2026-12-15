<?php
/**
 * Modelo de Usuario: cuentas con acceso al sistema (administrador / recepcionista).
 */

require_once __DIR__ . '/../config/database.php';

class User {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function findByEmail($email) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE lower(email) = lower(:email)");
        $stmt->execute(['email' => $email]);
        return $stmt->fetch();
    }
}
