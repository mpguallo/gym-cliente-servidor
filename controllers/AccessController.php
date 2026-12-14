<?php
/**
 * Controlador del módulo Accesos
 *
 * Maneja las peticiones HTTP del CLIENTE. La lógica CRUD y la validación
 * están en CrudController; aquí solo se conecta con el MODELO y se definen
 * los textos de la VISTA.
 */

require_once __DIR__ . '/CrudController.php';
require_once __DIR__ . '/../models/AccessLog.php';

class AccessController extends CrudController {
    protected $route = 'access';
    protected $title = 'Accesos';
    protected $singular = 'Acceso';

    public function __construct() {
        $this->model = new AccessLog();
    }
}
