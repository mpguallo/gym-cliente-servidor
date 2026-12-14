<?php
/**
 * Modelo base CRUD
 *
 * Capa de acceso a datos reutilizable para los módulos nuevos.
 * Se ejecuta en el SERVIDOR y es la única capa que habla con PostgreSQL.
 *
 * Cada modelo hijo declara su tabla y la definición de campos:
 *   name, label, type (text|number|date|time|datetime-local|textarea|select),
 *   required, unique, options (lista fija) o ref (tabla relacionada), etc.
 * Los nombres de tabla/columna salen de estas definiciones (código del servidor),
 * nunca de la petición del CLIENTE; los valores siempre van con prepared statements.
 */

require_once __DIR__ . '/../config/database.php';

abstract class CrudModel {
    protected $db;
    protected $table;
    protected $fields = [];
    protected $orderBy = 't.id DESC';
    /** Columnas que juntas no pueden repetirse (ej. miembro + día + comida). */
    protected $uniqueTogether = [];

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getFields() {
        return $this->fields;
    }

    /**
     * Lista todos los registros; resuelve las claves foráneas a un texto legible
     * (columna "<campo>_label").
     */
    public function getAll() {
        $select = ['t.*'];
        $joins = [];
        foreach ($this->fields as $i => $field) {
            if (isset($field['ref'])) {
                $alias = 'r' . $i;
                $select[] = "$alias.{$field['ref']['column']} AS {$field['name']}_label";
                $joins[] = "LEFT JOIN {$field['ref']['table']} $alias ON $alias.id = t.{$field['name']}";
            }
        }

        $sql = 'SELECT ' . implode(', ', $select)
             . " FROM {$this->table} t " . implode(' ', $joins)
             . " ORDER BY {$this->orderBy}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Opciones [id => texto] de un campo que referencia a otra tabla.
     */
    public function getRefOptions(array $field) {
        $table = $field['ref']['table'];
        $column = $field['ref']['column'];
        $stmt = $this->db->prepare("SELECT id, $column AS label FROM $table ORDER BY $column");
        $stmt->execute();
        $options = [];
        foreach ($stmt->fetchAll() as $row) {
            $options[$row['id']] = $row['label'];
        }
        return $options;
    }

    public function create(array $data) {
        $values = $this->extract($data);
        // Los valores nulos se omiten al crear para que apliquen los DEFAULT de la tabla
        $values = array_filter($values, function ($v) {
            return $v !== null;
        });

        $columns = array_keys($values);
        $sql = "INSERT INTO {$this->table} (" . implode(', ', $columns) . ') VALUES (:'
             . implode(', :', $columns) . ') RETURNING id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($values);
        return $stmt->fetchColumn();
    }

    public function update($id, array $data) {
        $values = $this->extract($data);
        $sets = [];
        foreach (array_keys($values) as $column) {
            $sets[] = "$column = :$column";
        }
        $values['id'] = $id;
        $stmt = $this->db->prepare("UPDATE {$this->table} SET " . implode(', ', $sets) . ' WHERE id = :id');
        return $stmt->execute($values);
    }

    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Comprueba si un valor ya existe en una columna (para campos únicos).
     */
    public function valueExists($column, $value, $excludeId = null) {
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE $column = :value";
        $params = ['value' => $value];
        if ($excludeId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params['exclude_id'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    }

    public function getUniqueTogether() {
        return $this->uniqueTogether;
    }

    /**
     * Comprueba si ya existe un registro con la misma combinación de columnas únicas.
     */
    public function combinationExists(array $data, $excludeId = null) {
        $conditions = [];
        $params = [];
        foreach ($this->uniqueTogether as $column) {
            $conditions[] = "$column = :$column";
            $params[$column] = trim((string) ($data[$column] ?? ''));
        }
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE " . implode(' AND ', $conditions);
        if ($excludeId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params['exclude_id'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Toma solo los campos declarados; cadenas vacías pasan a NULL.
     */
    private function extract(array $data) {
        $values = [];
        foreach ($this->fields as $field) {
            $value = isset($data[$field['name']]) ? trim((string) $data[$field['name']]) : '';
            if ($value === '') {
                $value = null;
            } elseif ($field['type'] === 'datetime-local') {
                $value = str_replace('T', ' ', $value);
            }
            $values[$field['name']] = $value;
        }
        return $values;
    }
}
