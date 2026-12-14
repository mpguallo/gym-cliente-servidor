<?php
/**
 * Controlador del módulo Dieta Semanal
 *
 * Maneja las peticiones HTTP del CLIENTE. La lógica CRUD y la validación
 * están en CrudController; aquí solo se conecta con el MODELO y se definen
 * los textos de la VISTA.
 */

require_once __DIR__ . '/CrudController.php';
require_once __DIR__ . '/../models/DietPlan.php';

class DietController extends CrudController {
    protected $route = 'diet';
    protected $title = 'Dieta Semanal';
    protected $singular = 'Comida del Plan';

    public function __construct() {
        $this->model = new DietPlan();
    }
}
