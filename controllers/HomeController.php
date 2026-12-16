<?php
/**
 * Controlador de la Landing Page pública de FitLife.
 *
 * Muestra la portada pública del gimnasio alimentada con datos reales de PostgreSQL
 * (clases, membresías, servicios y entrenadores) antes del Login.
 * Si el usuario ya inició sesión, redirige directamente al Dashboard.
 */

require_once __DIR__ . '/../models/Class.php';
require_once __DIR__ . '/../models/Payment.php';
require_once __DIR__ . '/../models/Service.php';
require_once __DIR__ . '/../models/Instructor.php';
require_once __DIR__ . '/../models/Member.php';

class HomeController {
    public function index() {
        if (Auth::check()) {
            header('Location: /index.php?controller=dashboard&action=index');
            exit;
        }

        $classes = (new ClassModel())->getAll();
        $membershipTypes = (new Payment())->getMembershipTypes();
        $allServices = (new Service())->getAll();
        $allInstructors = (new Instructor())->getAll();
        $allMembers = (new Member())->getAll();

        $services = array_values(array_filter($allServices, function ($s) {
            return ($s['status'] ?? 'active') === 'active';
        }));
        $instructors = array_values(array_filter($allInstructors, function ($i) {
            return ($i['status'] ?? 'active') === 'active';
        }));
        $activeMembers = array_values(array_filter($allMembers, function ($m) {
            return ($m['status'] ?? 'active') === 'active';
        }));
        $membersCount = count($allMembers);
        $activeMembersCount = count($activeMembers);

        require __DIR__ . '/../views/home/index.php';
    }
}
