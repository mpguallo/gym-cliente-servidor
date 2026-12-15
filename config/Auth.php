<?php
/**
 * Autenticación y autorización por roles (SERVIDOR).
 *
 * Dos roles:
 *  - admin:        puede todo.
 *  - receptionist: opera el día a día (miembros, pagos, accesos, casilleros) y consulta el resto;
 *                  no elimina registros ni modifica catálogos (clases, instructores, servicios,
 *                  productos, rutinas, dietas).
 *
 * Modo dos nodos: el CLIENTE (Nodo 1) está en otro origen, así que no depende de cookies.
 * El SERVIDOR entrega el identificador de sesión en la cabecera X-Session-Token; el cliente
 * lo guarda (sessionStorage) y lo reenvía en cada petición. Con strict mode, un token que el
 * servidor no emitió se descarta. La autorización se decide SIEMPRE aquí, nunca en el cliente.
 */
class Auth {
    /** Acciones permitidas por rol. Lo que no aparece, está prohibido. '*' = todo. */
    private static $permissions = [
        'admin' => '*',
        'receptionist' => [
            'dashboard' => ['index'],
            'member'    => ['index', 'create', 'store', 'edit', 'update'],
            'payment'   => ['index', 'create', 'store'],
            'access'    => ['index', 'create', 'store', 'edit', 'update'],
            'locker'    => ['index', 'create', 'store', 'edit', 'update'],
            'class'      => ['index'],
            'instructor' => ['index'],
            'service'    => ['index'],
            'product'    => ['index'],
            'routine'    => ['index'],
            'diet'       => ['index'],
        ],
    ];

    public static $roleLabels = ['admin' => 'Administrador', 'receptionist' => 'Recepcionista'];

    /** Inicia la sesión (en modo cliente remoto reutiliza el token enviado por el Nodo 1). */
    public static function boot($partial) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_set_cookie_params(['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);

        $token = $_SERVER['HTTP_X_SESSION_TOKEN'] ?? '';
        if ($partial && preg_match('/^[A-Za-z0-9,-]{22,128}$/', $token)) {
            session_id($token);
        }
        session_start();

        // Cada petición se revalida contra la base: si la cuenta se desactivó o eliminó, o cambió
        // de rol, el cambio rige de inmediato (no se confía en lo guardado al iniciar sesión).
        if (isset($_SESSION['user'])) {
            $fresh = (new User())->findById($_SESSION['user']['id']);
            if (!$fresh || $fresh['status'] !== 'active') {
                $_SESSION = [];
            } else {
                $_SESSION['user'] = [
                    'id' => (int) $fresh['id'],
                    'name' => $fresh['name'],
                    'email' => $fresh['email'],
                    'role' => $fresh['role'],
                ];
            }
        }

        if ($partial) {
            header('X-Session-Token: ' . session_id());
            $u = self::user();
            if ($u) {
                header('X-User-Name: ' . rawurlencode($u['name']));
                header('X-User-Role: ' . $u['role']);
            }
        }
    }

    public static function user() {
        return $_SESSION['user'] ?? null;
    }

    public static function check() {
        return self::user() !== null;
    }

    public static function role() {
        $u = self::user();
        return $u ? $u['role'] : null;
    }

    public static function can($controller, $action) {
        $role = self::role();
        if ($role === null || !isset(self::$permissions[$role])) {
            return false;
        }
        $rules = self::$permissions[$role];
        if ($rules === '*') {
            return true;
        }
        return isset($rules[$controller]) && in_array($action, $rules[$controller], true);
    }

    /** Valida credenciales. Devuelve el usuario o null (siempre ejecuta password_verify). */
    public static function attempt($email, $password) {
        $user = (new User())->findByEmail($email);
        // Hash falso para que el tiempo de respuesta no revele si el correo existe
        $hash = $user ? $user['password_hash'] : '$2y$10$D3Wp7xzjuKuTCG9Lmq1aLu82YFwb62JuwPkOhmztYfA6bZjULYPvu';
        $ok = password_verify($password, $hash);
        if (!$user || !$ok || $user['status'] !== 'active') {
            return null;
        }
        return $user;
    }

    public static function login($user, $partial) {
        // En modo cookie se renueva el id (evita fijación de sesión). En modo token el cliente
        // reenvía el mismo token en la redirección, por eso ahí se conserva.
        if (!$partial) {
            session_regenerate_id(true);
        }
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
        unset($_SESSION['failed']);
    }

    public static function logout() {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    /** Frena fuerza bruta: tras 5 fallos seguidos en la sesión, espera 30 s. */
    public static function throttled() {
        $f = $_SESSION['failed'] ?? ['n' => 0, 't' => 0];
        return $f['n'] >= 5 && (time() - $f['t']) < 30;
    }

    public static function registerFailure() {
        $f = $_SESSION['failed'] ?? ['n' => 0, 't' => 0];
        $_SESSION['failed'] = ['n' => $f['n'] + 1, 't' => time()];
    }
}
