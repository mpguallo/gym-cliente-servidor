<?php
/**
 * Modelo de Alimentación: plan de dieta semanal por miembro (día + comida).
 */

require_once __DIR__ . '/CrudModel.php';
require_once __DIR__ . '/Routine.php'; // reutiliza la lista de días de la semana

class DietPlan extends CrudModel {
    protected $table = 'diet_plans';
    protected $uniqueTogether = ['member_id', 'day_of_week', 'meal_type'];
    protected $orderBy = "r0.name, t.day_of_week, CASE t.meal_type WHEN 'breakfast' THEN 1 WHEN 'snack_am' THEN 2 WHEN 'lunch' THEN 3 WHEN 'snack_pm' THEN 4 ELSE 5 END";

    public function __construct() {
        parent::__construct();
        $this->fields = [
            // r0 es el alias del JOIN con members (primer campo con "ref"); ver CrudModel::getAll()
            ['name' => 'member_id', 'label' => 'Miembro', 'type' => 'select', 'required' => true,
                'ref' => ['table' => 'members', 'column' => 'name']],
            ['name' => 'day_of_week', 'label' => 'Día', 'type' => 'select', 'required' => true, 'options' => Routine::$days],
            ['name' => 'meal_type', 'label' => 'Comida', 'type' => 'select', 'required' => true,
                'options' => ['breakfast' => 'Desayuno', 'snack_am' => 'Colación mañana', 'lunch' => 'Almuerzo', 'snack_pm' => 'Colación tarde', 'dinner' => 'Cena']],
            ['name' => 'description', 'label' => 'Menú', 'type' => 'textarea', 'required' => true],
            ['name' => 'calories', 'label' => 'Calorías', 'type' => 'number', 'integer' => true, 'min' => 0, 'max' => 10000],
        ];
    }
}
