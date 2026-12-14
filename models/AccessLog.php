<?php
/**
 * Modelo de Accesos: registro de entradas y salidas de los miembros.
 */

require_once __DIR__ . '/CrudModel.php';

class AccessLog extends CrudModel {
    protected $table = 'access_logs';
    protected $orderBy = 't.access_time DESC';

    public function __construct() {
        parent::__construct();
        $this->fields = [
            ['name' => 'member_id', 'label' => 'Miembro', 'type' => 'select', 'required' => true,
                'ref' => ['table' => 'members', 'column' => 'name']],
            ['name' => 'access_type', 'label' => 'Tipo', 'type' => 'select', 'required' => true, 'default' => 'entry', 'badge' => true,
                'options' => ['entry' => 'Entrada', 'exit' => 'Salida']],
            ['name' => 'access_method', 'label' => 'Método', 'type' => 'select', 'required' => true, 'default' => 'manual',
                'options' => ['manual' => 'Manual', 'card' => 'Tarjeta', 'fingerprint' => 'Huella', 'qr' => 'Código QR']],
            ['name' => 'access_time', 'label' => 'Fecha y hora', 'type' => 'datetime-local', 'required' => true, 'default' => 'now'],
            ['name' => 'notes', 'label' => 'Notas', 'type' => 'textarea', 'list' => false],
        ];
    }
}
