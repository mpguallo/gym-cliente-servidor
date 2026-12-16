<?php
/**
 * Controlador del módulo Rutinas de Ejercicios
 *
 * Maneja las peticiones HTTP del CLIENTE. La lógica CRUD y la validación
 * están en CrudController; aquí solo se conecta con el MODELO y se definen
 * los textos de la VISTA.
 */

require_once __DIR__ . '/CrudController.php';
require_once __DIR__ . '/../models/Routine.php';

class RoutineController extends CrudController {
    protected $route = 'routine';
    protected $title = 'Rutinas de Ejercicios';
    protected $singular = 'Ejercicio de Rutina';

    public function __construct() {
        $this->model = new Routine();
    }

    public function index() {
        $rows = $this->model->getAll();
        $days = Routine::$days;
        $title = $this->title;
        $route = $this->route;
        require __DIR__ . '/../views/routines/index.php';
    }
}
