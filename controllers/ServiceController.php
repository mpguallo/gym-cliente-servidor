<?php
/**
 * Controlador del módulo Servicios
 *
 * Maneja las peticiones HTTP del CLIENTE. La lógica CRUD y la validación
 * están en CrudController; aquí solo se conecta con el MODELO y se definen
 * los textos de la VISTA.
 */

require_once __DIR__ . '/CrudController.php';
require_once __DIR__ . '/../models/Service.php';

class ServiceController extends CrudController {
    protected $route = 'service';
    protected $title = 'Servicios';
    protected $singular = 'Servicio';

    public function __construct() {
        $this->model = new Service();
    }

    public function index() {
        $rows = $this->model->getAll();
        $title = $this->title;
        $route = $this->route;
        require __DIR__ . '/../views/services/index.php';
    }
}
