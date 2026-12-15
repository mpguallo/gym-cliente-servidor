<?php
/**
 * Controlador de Usuarios (solo administrador: lo garantiza el router con Auth::can).
 *
 * Reglas de seguridad:
 *  - La contraseña se guarda con password_hash; nunca se muestra ni se devuelve.
 *  - Nadie puede eliminarse, desactivarse ni quitarse el rol de administrador a sí mismo.
 *  - Siempre debe quedar al menos un administrador activo.
 */

require_once __DIR__ . '/../config/Auth.php';
require_once __DIR__ . '/../models/User.php';

class UserController {
    private $users;

    public function __construct() {
        $this->users = new User();
    }

    public function index() {
        $users = $this->users->getAll();
        $currentId = Auth::user()['id'];
        require_once __DIR__ . '/../views/users/index.php';
    }

    public function create() {
        $errors = [];
        require_once __DIR__ . '/../views/users/create.php';
    }

    public function store() {
        $errors = $this->validate($_POST, null);
        if (empty($errors)) {
            $this->users->create($this->clean($_POST));
            header('Location: /index.php?controller=user&action=index&success=created');
            exit;
        }
        require_once __DIR__ . '/../views/users/create.php';
    }

    public function edit() {
        $user = $this->findFromQuery();
        $errors = [];
        $currentId = Auth::user()['id'];
        require_once __DIR__ . '/../views/users/edit.php';
    }

    public function update() {
        $id = $_POST['id'] ?? '';
        $user = ctype_digit((string) $id) ? $this->users->findById((int) $id) : false;
        if (!$user) {
            header('Location: /index.php?controller=user&action=index&error=not_found');
            exit;
        }
        $currentId = Auth::user()['id'];
        $errors = $this->validate($_POST, (int) $user['id']);

        if (empty($errors)) {
            $this->users->update((int) $user['id'], $this->clean($_POST));
            header('Location: /index.php?controller=user&action=index&success=updated');
            exit;
        }
        require_once __DIR__ . '/../views/users/edit.php';
    }

    /** Solo por POST. */
    public function delete() {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            die('Método no permitido');
        }
        $id = $_POST['id'] ?? '';
        $user = ctype_digit((string) $id) ? $this->users->findById((int) $id) : false;
        if (!$user) {
            header('Location: /index.php?controller=user&action=index&error=not_found');
            exit;
        }
        if ((int) $user['id'] === Auth::user()['id']) {
            header('Location: /index.php?controller=user&action=index&error=self_delete');
            exit;
        }
        if ($user['role'] === 'admin' && $user['status'] === 'active' && $this->users->otherActiveAdmins((int) $user['id']) === 0) {
            header('Location: /index.php?controller=user&action=index&error=last_admin');
            exit;
        }
        $this->users->delete((int) $user['id']);
        header('Location: /index.php?controller=user&action=index&success=deleted');
        exit;
    }

    private function findFromQuery() {
        $id = $_GET['id'] ?? '';
        $user = ctype_digit((string) $id) ? $this->users->findById((int) $id) : false;
        if (!$user) {
            header('Location: /index.php?controller=user&action=index&error=not_found');
            exit;
        }
        return $user;
    }

    private function clean($data) {
        return [
            'name' => trim((string) ($data['name'] ?? '')),
            'email' => trim((string) ($data['email'] ?? '')),
            'password' => (string) ($data['password'] ?? ''),
            'role' => $data['role'] ?? 'receptionist',
            'status' => $data['status'] ?? 'active',
        ];
    }

    private function textLength($text) {
        return (int) preg_match_all('/./us', (string) $text);
    }

    /** $editId = null al crear. Devuelve [campo => mensaje]. */
    private function validate($data, $editId) {
        $errors = [];
        foreach (['name', 'email', 'password', 'role', 'status'] as $f) {
            if (isset($data[$f]) && !is_string($data[$f])) {
                return ['name' => 'Datos no válidos'];
            }
        }
        $d = $this->clean($data);
        if (!preg_match('//u', $d['name'] . $d['email'] . $d['password'])) {
            return ['name' => 'Los datos contienen caracteres no válidos'];
        }

        if ($d['name'] === '') {
            $errors['name'] = 'El nombre es requerido';
        } elseif ($this->textLength($d['name']) > 100) {
            $errors['name'] = 'El nombre no puede superar 100 caracteres';
        }

        if ($d['email'] === '') {
            $errors['email'] = 'El correo es requerido';
        } elseif (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || strlen($d['email']) > 100) {
            $errors['email'] = 'El correo no es válido';
        } elseif ($this->users->emailExists($d['email'], $editId)) {
            $errors['email'] = 'Ya existe una cuenta con ese correo';
        }

        if ($editId === null || $d['password'] !== '') {
            if ($d['password'] === '') {
                $errors['password'] = 'La contraseña es requerida';
            } elseif (strlen($d['password']) < 8) {
                $errors['password'] = 'La contraseña debe tener al menos 8 caracteres';
            } elseif (strlen($d['password']) > 72) {
                $errors['password'] = 'La contraseña no puede superar 72 caracteres';
            } elseif (!preg_match('/[A-Za-z]/', $d['password']) || !preg_match('/\d/', $d['password'])) {
                $errors['password'] = 'La contraseña debe incluir letras y números';
            }
        }

        if (!in_array($d['role'], ['admin', 'receptionist'], true)) {
            $errors['role'] = 'El rol no es válido';
        }
        if (!in_array($d['status'], ['active', 'inactive'], true)) {
            $errors['status'] = 'El estado no es válido';
        }

        // Protecciones al editar
        if ($editId !== null && empty($errors['role']) && empty($errors['status'])) {
            $current = $this->users->findById($editId);
            $isSelf = $editId === Auth::user()['id'];
            if ($isSelf && ($d['role'] !== 'admin' || $d['status'] !== 'active')) {
                $errors['role'] = 'No puedes quitarte el rol de administrador ni desactivar tu propia cuenta';
            } elseif ($current['role'] === 'admin' && $current['status'] === 'active'
                      && ($d['role'] !== 'admin' || $d['status'] !== 'active')
                      && $this->users->otherActiveAdmins($editId) === 0) {
                $errors['role'] = 'Debe quedar al menos un administrador activo';
            }
        }
        return $errors;
    }
}
