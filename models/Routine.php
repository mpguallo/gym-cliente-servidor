<?php
/**
 * Modelo de Rutinas de ejercicios.
 *
 * Cada fila es un ejercicio de una rutina (el nombre de la rutina agrupa los
 * ejercicios). La rutina puede asignarse a un miembro o quedar como plantilla.
 */

require_once __DIR__ . '/CrudModel.php';

class Routine extends CrudModel {
    protected $table = 'routines';
    protected $orderBy = 't.name, t.day_of_week, t.id';

    public static $days = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];

    public function __construct() {
        parent::__construct();
        $this->fields = [
            ['name' => 'name', 'label' => 'Rutina', 'type' => 'text', 'required' => true],
            ['name' => 'member_id', 'label' => 'Miembro (vacío = plantilla)', 'type' => 'select',
                'ref' => ['table' => 'members', 'column' => 'name']],
            ['name' => 'level', 'label' => 'Nivel', 'type' => 'select', 'required' => true, 'default' => 'beginner',
                'options' => ['beginner' => 'Principiante', 'intermediate' => 'Intermedio', 'advanced' => 'Avanzado']],
            ['name' => 'day_of_week', 'label' => 'Día', 'type' => 'select', 'required' => true, 'options' => self::$days],
            ['name' => 'exercise', 'label' => 'Ejercicio', 'type' => 'text', 'required' => true],
            ['name' => 'sets', 'label' => 'Series', 'type' => 'number', 'required' => true, 'integer' => true, 'min' => 1, 'max' => 50],
            ['name' => 'reps', 'label' => 'Repeticiones', 'type' => 'number', 'required' => true, 'integer' => true, 'min' => 1, 'max' => 500],
            ['name' => 'rest_seconds', 'label' => 'Descanso (s)', 'type' => 'number', 'integer' => true, 'min' => 0, 'max' => 3600, 'default' => '60', 'list' => false],
            ['name' => 'notes', 'label' => 'Notas', 'type' => 'textarea', 'list' => false],
        ];
    }
}
