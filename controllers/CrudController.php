<?php
/**
 * Controlador base CRUD
 *
 * Recibe las peticiones HTTP del CLIENTE, valida en el SERVIDOR, delega en el
 * MODELO y responde con una VISTA HTML o una redirección. Los controladores de
 * cada módulo solo declaran su modelo, su ruta y sus textos.
 */

require_once __DIR__ . '/../models/CrudModel.php';

abstract class CrudController {
    /** @var CrudModel */
    protected $model;
    protected $route;      // valor de ?controller=
    protected $title;      // "Casilleros"
    protected $singular;   // "Casillero"

    public function index() {
        $rows = $this->model->getAll();
        $this->render('index', ['rows' => $rows]);
    }

    public function create() {
        $this->render('form', [
            'row' => $this->defaults(),
            'errors' => [],
            'isEdit' => false
        ]);
    }

    public function store() {
        $this->requirePost();
        $errors = $this->validate($_POST);

        if (empty($errors)) {
            $this->model->create($_POST);
            $this->redirect('created');
        }

        $this->render('form', ['row' => $_POST, 'errors' => $errors, 'isEdit' => false]);
    }

    public function edit() {
        $id = $this->readId($_GET);
        $row = $id ? $this->model->getById($id) : false;

        if (!$row) {
            $this->redirect(null, 'not_found');
        }

        $this->render('form', ['row' => $row, 'errors' => [], 'isEdit' => true]);
    }

    public function update() {
        $this->requirePost();
        $id = $this->readId($_POST);

        if (!$id || !$this->model->getById($id)) {
            $this->redirect(null, 'not_found');
        }

        $errors = $this->validate($_POST, $id);

        if (empty($errors)) {
            $this->model->update($id, $_POST);
            $this->redirect('updated');
        }

        $row = $_POST;
        $row['id'] = $id;
        $this->render('form', ['row' => $row, 'errors' => $errors, 'isEdit' => true]);
    }

    /**
     * Eliminar modifica datos, por eso solo se acepta por POST (no por un enlace GET).
     */
    public function delete() {
        $this->requirePost();
        $id = $this->readId($_POST);

        if ($id) {
            $this->model->delete($id);
            $this->redirect('deleted');
        }
        $this->redirect(null, 'delete_failed');
    }

    /**
     * Valores iniciales del formulario de creación (campo "default": today|now|literal).
     */
    protected function defaults() {
        $row = [];
        foreach ($this->model->getFields() as $field) {
            if (!isset($field['default'])) {
                continue;
            }
            if ($field['default'] === 'today') {
                $row[$field['name']] = date('Y-m-d');
            } elseif ($field['default'] === 'now') {
                $row[$field['name']] = date('Y-m-d\TH:i');
            } else {
                $row[$field['name']] = $field['default'];
            }
        }
        return $row;
    }

    /**
     * SERVIDOR: valida los datos del CLIENTE según la definición de campos.
     */
    protected function validate(array $data, $excludeId = null) {
        $errors = [];

        foreach ($this->model->getFields() as $field) {
            $name = $field['name'];
            $label = $field['label'];
            $value = isset($data[$name]) ? trim((string) $data[$name]) : '';

            if ($value === '') {
                if (!empty($field['required'])) {
                    $errors[$name] = "$label es requerido";
                }
                continue;
            }

            // Texto con bytes que no son UTF-8 válido: se rechaza antes de llegar a la base de datos
            if (!preg_match('//u', $value)) {
                $errors[$name] = "$label contiene caracteres no válidos";
                continue;
            }

            switch ($field['type']) {
                case 'number':
                    if (!is_numeric($value)) {
                        $errors[$name] = "$label debe ser un número";
                    } elseif (!empty($field['integer']) && filter_var($value, FILTER_VALIDATE_INT) === false) {
                        $errors[$name] = "$label debe ser un número entero";
                    } elseif (isset($field['min']) && $value < $field['min']) {
                        $errors[$name] = "$label debe ser mayor o igual a {$field['min']}";
                    } elseif (isset($field['max']) && $value > $field['max']) {
                        $errors[$name] = "$label debe ser menor o igual a {$field['max']}";
                    }
                    break;

                case 'date':
                    $d = DateTime::createFromFormat('Y-m-d', $value);
                    if (!$d || $d->format('Y-m-d') !== $value) {
                        $errors[$name] = "$label no es una fecha válida";
                    }
                    break;

                case 'time':
                    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $value)) {
                        $errors[$name] = "$label no es una hora válida";
                    }
                    break;

                case 'datetime-local':
                    $d = DateTime::createFromFormat('Y-m-d\TH:i', $value);
                    if (!$d || $d->format('Y-m-d\TH:i') !== $value) {
                        $errors[$name] = "$label no es una fecha y hora válida";
                    }
                    break;

                case 'select':
                    if (isset($field['ref'])) {
                        if (!ctype_digit($value) || !array_key_exists($value, $this->model->getRefOptions($field))) {
                            $errors[$name] = "Seleccione un valor válido para $label";
                        }
                    } elseif (!array_key_exists($value, $field['options'])) {
                        $errors[$name] = "Seleccione un valor válido para $label";
                    }
                    break;

                default: // text, textarea
                    $max = $field['maxlength'] ?? ($field['type'] === 'text' ? 100 : 2000);
                    if ($this->textLength($value) > $max) {
                        $errors[$name] = "$label no puede superar $max caracteres";
                    }
            }

            if (!isset($errors[$name]) && !empty($field['unique'])
                && $this->model->valueExists($name, $value, $excludeId)) {
                $errors[$name] = "$label ya está registrado";
            }
        }

        // Combinación única (ej. una sola comida por miembro, día y tipo)
        $combo = $this->model->getUniqueTogether();
        if ($combo && empty($errors) && $this->model->combinationExists($data, $excludeId)) {
            $errors[end($combo)] = 'Ya existe un registro con esta combinación de ' . implode(', ', $combo);
        }

        return $errors;
    }

    /**
     * Genera la respuesta HTML para el CLIENTE.
     */
    protected function render($view, array $vars = []) {
        $fields = $this->model->getFields();
        $refOptions = [];
        foreach ($fields as $field) {
            if (isset($field['ref'])) {
                $refOptions[$field['name']] = $this->model->getRefOptions($field);
            }
        }

        $module = [
            'route' => $this->route,
            'title' => $this->title,
            'singular' => $this->singular,
            'fields' => $fields,
            'refOptions' => $refOptions
        ];
        extract($vars);
        require __DIR__ . '/../views/crud/' . $view . '.php';
    }

    protected function redirect($success = null, $error = null) {
        $url = '/index.php?controller=' . $this->route . '&action=index';
        $url .= $success ? '&success=' . $success : '&error=' . $error;
        header('Location: ' . $url);
        exit;
    }

    /**
     * Cantidad de caracteres (UTF-8) sin depender de la extensión mbstring.
     */
    protected function textLength($text) {
        return (int) preg_match_all('/./us', (string) $text);
    }

    protected function requirePost() {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            die('Método no permitido');
        }
    }

    protected function readId(array $source) {
        $id = $source['id'] ?? null;
        return ($id !== null && ctype_digit((string) $id)) ? (int) $id : null;
    }
}
