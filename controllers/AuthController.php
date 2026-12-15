<?php
/**
 * Controlador de autenticación: inicio y cierre de sesión.
 */

require_once __DIR__ . '/../config/Auth.php';
require_once __DIR__ . '/../models/User.php';

class AuthController {
    public function login() {
        if (Auth::check()) {
            header('Location: /index.php?controller=dashboard&action=index');
            exit;
        }

        $error = '';
        $email = '';
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $email = trim((string) ($_POST['email'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');

            if (Auth::throttled()) {
                http_response_code(429);
                $error = 'Demasiados intentos. Espere 30 segundos e intente de nuevo.';
            } elseif ($email === '' || $password === '' || strlen($email) > 100 || strlen($password) > 200) {
                $error = 'Ingrese su correo y su contraseña.';
            } else {
                $user = Auth::attempt($email, $password);
                if ($user) {
                    Auth::login($user, defined('PARTIAL_RESPONSE') && PARTIAL_RESPONSE);
                    header('Location: /index.php?controller=dashboard&action=index&success=login');
                    exit;
                }
                Auth::registerFailure();
                $error = 'Correo o contraseña incorrectos.';
            }
        }

        require_once __DIR__ . '/../views/auth/login.php';
    }

    /** Solo por POST: evita que un enlace externo cierre la sesión. */
    public function logout() {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            die('Método no permitido');
        }
        Auth::logout();
        header('Location: /index.php?controller=auth&action=login&success=logout');
        exit;
    }
}
