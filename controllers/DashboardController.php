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
            'totalMembers' => $model->totalMembers(),
            'instructors' => $model->activeInstructors(),
            'classesCount' => $model->totalClasses(),
            'routinesCount' => $model->totalRoutines(),
            'featuredClasses' => $model->featuredClasses(),
            'weeklyAccesses' => $model->weeklyAccesses(),
            'activity28Days' => $model->activity28Days(),
            'paymentMethods' => $model->paymentMethodsSummary(),
            'productsSummary' => $model->productsSummary(),
            'accesses' => $model->accessesToday(),
            'income' => $model->paymentsThisMonth(),
            'paymentsCount' => $model->paymentsCountThisMonth(),
            'monthlyRevenue' => $model->monthlyRevenue(),
            'featuredInstructors' => $model->featuredInstructors(),
            'lockers' => $model->lockers(),
            'lastAccesses' => $model->lastAccesses(),
            'lastPayments' => $model->lastPayments(),
            'lowStock' => $model->lowStock(),
        ];
        require_once __DIR__ . '/../views/dashboard/index.php';
    }
}
