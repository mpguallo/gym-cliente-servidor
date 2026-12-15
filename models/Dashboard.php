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

    public function totalMembers() {
        return $this->scalar("SELECT COUNT(*) FROM members");
    }

    public function activeInstructors() {
        return $this->scalar("SELECT COUNT(*) FROM instructors WHERE status = 'active'");
    }

    public function totalClasses() {
        return $this->scalar("SELECT COUNT(*) FROM classes");
    }

    public function totalRoutines() {
        return $this->scalar("SELECT COUNT(DISTINCT name) FROM routines");
    }

    /** Clases destacadas para el banner principal y la fila de tarjetas populares. */
    public function featuredClasses() {
        return $this->rows(
            "SELECT id, name, instructor, schedule_time, schedule_days, capacity, description
             FROM classes
             ORDER BY id ASC
             LIMIT 5"
        );
    }

    /** Entradas de los últimos 7 días (Lun-Dom) para el gráfico de progreso semanal. */
    public function weeklyAccesses() {
        return $this->rows(
            "SELECT d.day::date AS day_date,
                    EXTRACT(DOW FROM d.day)::int AS dow,
                    COUNT(a.id)::int AS total
             FROM generate_series(
                 CURRENT_DATE - INTERVAL '6 days',
                 CURRENT_DATE,
                 INTERVAL '1 day'
             ) AS d(day)
             LEFT JOIN access_logs a
                 ON a.access_time::date = d.day::date
                AND a.access_type = 'entry'
             GROUP BY d.day
             ORDER BY d.day"
        );
    }

    /** Total de productos activos y cuántos tienen stock saludable (> 5). */
    public function productsSummary() {
        return $this->db->query(
            "SELECT COUNT(*)::int AS total,
                    COUNT(*) FILTER (WHERE stock > 5)::int AS healthy
             FROM products
             WHERE status = 'active'"
        )->fetch();
    }

    /** Actividad de los últimos 28 días para la matriz de puntos (estilo Progress Month). */
    public function activity28Days() {
        return $this->rows(
            "SELECT d.day::date AS day_date,
                    COUNT(a.id)::int AS total
             FROM generate_series(
                 CURRENT_DATE - INTERVAL '27 days',
                 CURRENT_DATE,
                 INTERVAL '1 day'
             ) AS d(day)
             LEFT JOIN access_logs a
                 ON a.access_time::date = d.day::date
                AND a.access_type = 'entry'
             GROUP BY d.day
             ORDER BY d.day"
        );
    }

    /** Desglose de ingresos por método de pago (efectivo, tarjeta, transferencia). */
    public function paymentMethodsSummary() {
        return $this->rows(
            "SELECT payment_method,
                    COALESCE(SUM(amount), 0)::float AS total,
                    COUNT(*)::int AS count
             FROM payments
             GROUP BY payment_method"
        );
    }

    public function accessesToday() {
        return $this->scalar("SELECT COUNT(*) FROM access_logs WHERE access_time::date = CURRENT_DATE AND access_type = 'entry'");
    }

    public function paymentsThisMonth() {
        return (float) $this->db->query(
            "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE date_trunc('month', payment_date) = date_trunc('month', CURRENT_DATE)"
        )->fetchColumn();
    }

    public function paymentsCountThisMonth() {
        return $this->scalar(
            "SELECT COUNT(*) FROM payments WHERE date_trunc('month', payment_date) = date_trunc('month', CURRENT_DATE)"
        );
    }

    /** Ingresos mensuales de los últimos 8 meses para el gráfico de barras. */
    public function monthlyRevenue() {
        return $this->rows(
            "SELECT to_char(m.month_start, 'YYYY-MM') AS ym,
                    EXTRACT(MONTH FROM m.month_start)::int AS month_num,
                    COALESCE(SUM(p.amount), 0)::float AS total,
                    COUNT(p.id)::int AS count
             FROM generate_series(
                 date_trunc('month', CURRENT_DATE) - INTERVAL '7 months',
                 date_trunc('month', CURRENT_DATE),
                 INTERVAL '1 month'
             ) AS m(month_start)
             LEFT JOIN payments p
                 ON date_trunc('month', p.payment_date) = m.month_start
             GROUP BY m.month_start
             ORDER BY m.month_start"
        );
    }

    /** Instructores activos para la tarjeta Personal Trainer. */
    public function featuredInstructors() {
        return $this->rows(
            "SELECT id, name, specialization, hire_date, status
             FROM instructors
             WHERE status = 'active'
             ORDER BY hire_date ASC, id ASC"
        );
    }

    public function lockers() {
        return $this->rows("SELECT id, number, status, location FROM lockers ORDER BY number");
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
