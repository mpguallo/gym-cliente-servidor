<?php
/**
 * Modelo de Casilleros: número, ubicación, estado y miembro asignado.
 */

require_once __DIR__ . '/CrudModel.php';

class Locker extends CrudModel {
    protected $table = 'lockers';
    protected $orderBy = 't.number';

    public function __construct() {
        parent::__construct();
        $this->fields = [
            ['name' => 'number', 'label' => 'Número', 'type' => 'text', 'required' => true, 'unique' => true, 'maxlength' => 10],
            ['name' => 'location', 'label' => 'Ubicación', 'type' => 'text'],
            ['name' => 'status', 'label' => 'Estado', 'type' => 'select', 'required' => true, 'default' => 'available', 'badge' => true,
                'options' => ['available' => 'Disponible', 'occupied' => 'Ocupado', 'maintenance' => 'Mantenimiento']],
            ['name' => 'member_id', 'label' => 'Miembro asignado', 'type' => 'select',
                'ref' => ['table' => 'members', 'column' => 'name']],
            ['name' => 'assigned_date', 'label' => 'Fecha de asignación', 'type' => 'date'],
        ];
    }
}
