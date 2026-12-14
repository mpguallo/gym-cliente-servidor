<?php
/**
 * Controlador del módulo Casilleros
 *
 * Maneja las peticiones HTTP del CLIENTE. La lógica CRUD y la validación
 * están en CrudController; aquí solo se conecta con el MODELO y se definen
 * los textos de la VISTA.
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
}
