<?php
/**
 * Controlador del módulo Productos del Gimnasio
 *
 * Maneja las peticiones HTTP del CLIENTE. La lógica CRUD y la validación
 * están en CrudController; aquí solo se conecta con el MODELO y se definen
 * los textos de la VISTA.
 */

require_once __DIR__ . '/CrudController.php';
require_once __DIR__ . '/../models/Product.php';

class ProductController extends CrudController {
    protected $route = 'product';
    protected $title = 'Productos del Gimnasio';
    protected $singular = 'Producto';

    public function __construct() {
        $this->model = new Product();
    }
}
