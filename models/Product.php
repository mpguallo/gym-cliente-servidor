<?php
/**
 * Modelo de Productos del gimnasio (suplementos, bebidas, accesorios).
 */

require_once __DIR__ . '/CrudModel.php';

class Product extends CrudModel {
    protected $table = 'products';
    protected $orderBy = 't.category, t.name';

    public function __construct() {
        parent::__construct();
        $this->fields = [
            ['name' => 'name', 'label' => 'Nombre', 'type' => 'text', 'required' => true, 'unique' => true],
            ['name' => 'category', 'label' => 'Categoría', 'type' => 'select', 'required' => true,
                'options' => ['supplement' => 'Suplementos', 'drink' => 'Bebidas', 'apparel' => 'Ropa', 'accessory' => 'Accesorios']],
            ['name' => 'price', 'label' => 'Precio', 'type' => 'number', 'required' => true, 'min' => 0, 'step' => '0.01', 'format' => 'money'],
            ['name' => 'stock', 'label' => 'Stock', 'type' => 'number', 'required' => true, 'integer' => true, 'min' => 0, 'default' => '0'],
            ['name' => 'status', 'label' => 'Estado', 'type' => 'select', 'required' => true, 'default' => 'active', 'badge' => true,
                'options' => ['active' => 'Activo', 'inactive' => 'Inactivo']],
            ['name' => 'description', 'label' => 'Descripción', 'type' => 'textarea', 'list' => false],
        ];
    }
}
