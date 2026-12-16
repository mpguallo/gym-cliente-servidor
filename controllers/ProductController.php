<?php
/**
 * Controlador del módulo Productos del Gimnasio
 *
 * Maneja las peticiones HTTP del CLIENTE. La lógica CRUD y la validación
 * están en CrudController; el listado usa una vista catálogo Pro Shop con
 * filtros por categoría, barras de stock y modo Tabla.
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
        require __DIR__ . '/../views/products/index.php';
    }
}
