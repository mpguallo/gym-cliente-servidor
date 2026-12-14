<?php
/**
 * Modelo de Servicios del gimnasio (spa, nutrición, entrenador personal, etc.)
 */

require_once __DIR__ . '/CrudModel.php';

class Service extends CrudModel {
    protected $table = 'services';
    protected $orderBy = 't.name';

    public function __construct() {
        parent::__construct();
        $this->fields = [
            ['name' => 'name', 'label' => 'Nombre', 'type' => 'text', 'required' => true, 'unique' => true],
            ['name' => 'price', 'label' => 'Precio', 'type' => 'number', 'required' => true, 'min' => 0, 'step' => '0.01', 'format' => 'money'],
            ['name' => 'duration_minutes', 'label' => 'Duración (min)', 'type' => 'number', 'required' => true, 'integer' => true, 'min' => 1],
            ['name' => 'status', 'label' => 'Estado', 'type' => 'select', 'required' => true, 'default' => 'active', 'badge' => true,
                'options' => ['active' => 'Activo', 'inactive' => 'Inactivo']],
            ['name' => 'description', 'label' => 'Descripción', 'type' => 'textarea', 'list' => false],
        ];
    }
}
