<?php
/**
 * Controlador del módulo Casilleros
 *
 * Maneja las peticiones HTTP del CLIENTE. La lógica CRUD y la validación
 * están en CrudController; la pantalla de listado usa una vista interactiva
 * con plano de planta y bancos visuales de casilleros.
 */

require_once __DIR__ . '/CrudController.php';
require_once __DIR__ . '/../models/Locker.php';

class LockerController extends CrudController {
    protected $route = 'locker';
    protected $title = 'Casilleros';
    protected $singular = 'Casillero';

    public function __construct() {
        $this->model = new Locker();
    }

    public function index() {
        $rows = $this->model->getAll();
        $fields = $this->model->getFields();
        $module = [
            'route' => $this->route,
            'title' => $this->title,
            'singular' => $this->singular,
            'fields' => $fields,
            'refOptions' => [],
        ];
        require __DIR__ . '/../views/lockers/index.php';
    }
}
