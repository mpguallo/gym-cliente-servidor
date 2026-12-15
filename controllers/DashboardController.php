<?php
/**
 * Controlador del panel "Hoy" (pantalla de inicio).
 */

require_once __DIR__ . '/../models/Dashboard.php';

class DashboardController {
    public function index() {
        $model = new Dashboard();
        $data = [
            'today' => $model->today(),
            'inside' => $model->insideNow(),
            'members' => $model->activeMembers(),
            'accesses' => $model->accessesToday(),
            'income' => $model->paymentsThisMonth(),
            'lockers' => $model->lockers(),
            'lastAccesses' => $model->lastAccesses(),
            'lastPayments' => $model->lastPayments(),
            'lowStock' => $model->lowStock(),
        ];
        require_once __DIR__ . '/../views/dashboard/index.php';
    }
}
