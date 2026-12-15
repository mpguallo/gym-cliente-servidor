<?php
/**
 * Modelo del panel "Hoy": consultas de solo lectura que resumen el estado del gimnasio.
 */

require_once __DIR__ . '/../config/database.php';

class Dashboard {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    private function scalar($sql) {
        return (int) $this->db->query($sql)->fetchColumn();
    }

    private function rows($sql) {
        return $this->db->query($sql)->fetchAll();
    }

    /** Miembros cuyo último registro de hoy es una entrada (siguen dentro). */
    public function insideNow() {
        return $this->scalar(
            "SELECT COUNT(*) FROM (
                SELECT DISTINCT ON (member_id) access_type
                FROM access_logs
                WHERE access_time::date = CURRENT_DATE
                ORDER BY member_id, access_time DESC, id DESC
            ) last WHERE access_type = 'entry'"
        );
    }

    /** Fecha de hoy según la base de datos (la misma que usan las consultas de abajo). */
    public function today() {
        return $this->db->query("SELECT CURRENT_DATE AS d, EXTRACT(DOW FROM CURRENT_DATE)::int AS dow")->fetch();
    }

    public function activeMembers() {
        return $this->scalar("SELECT COUNT(*) FROM members WHERE status = 'active'");
    }

    public function accessesToday() {
        return $this->scalar("SELECT COUNT(*) FROM access_logs WHERE access_time::date = CURRENT_DATE AND access_type = 'entry'");
    }

    public function paymentsThisMonth() {
        return (float) $this->db->query(
            "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE date_trunc('month', payment_date) = date_trunc('month', CURRENT_DATE)"
        )->fetchColumn();
    }

    public function lockers() {
        return $this->rows("SELECT id, number, status FROM lockers ORDER BY number");
    }

    public function lastAccesses() {
        return $this->rows(
            "SELECT a.access_type, a.access_time, m.name
             FROM access_logs a JOIN members m ON m.id = a.member_id
             ORDER BY a.access_time DESC, a.id DESC LIMIT 5"
        );
    }

    public function lastPayments() {
        return $this->rows(
            "SELECT p.amount, p.payment_date, m.name
             FROM payments p JOIN members m ON m.id = p.member_id
             ORDER BY p.payment_date DESC, p.id DESC LIMIT 5"
        );
    }

    public function lowStock() {
        return $this->rows("SELECT name, stock FROM products WHERE status = 'active' AND stock <= 5 ORDER BY stock, name LIMIT 5");
    }
}
