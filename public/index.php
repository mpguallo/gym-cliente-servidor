<?php
/**
 * Punto de Entrada Principal - Router
 * 
 * Este archivo actúa como el SERVIDOR que recibe todas las peticiones HTTP del CLIENTE.
 * 
 * Flujo Cliente-Servidor:
 * 1. CLIENTE (navegador) → Envía petición HTTP a este archivo
 * 2. SERVIDOR (este archivo) → Interpreta la URL y delega al controlador apropiado
 * 3. CONTROLADOR → Procesa la petición, accede al MODELO
 * 4. MODELO → Consulta/actualiza la base de datos
 * 5. CONTROLADOR → Genera respuesta HTML usando la VISTA
 * 6. SERVIDOR → Envía respuesta HTML al CLIENTE
 * 7. CLIENTE → Renderiza la respuesta en el navegador
 */

// Configuración de rutas base
define('BASE_PATH', dirname(__DIR__));
define('PUBLIC_PATH', __DIR__);

// ---------------------------------------------------------------------------
// Modo dos nodos: este archivo es el NODO 2 (SERVIDOR).
// El NODO 1 (CLIENTE) es una página estática en otro origen (otro host/puerto)
// que consume este servidor por HTTP. Por eso se habilita CORS solo para los
// orígenes del cliente listados en CLIENT_ORIGIN (.env), separados por comas.
// ---------------------------------------------------------------------------
require_once BASE_PATH . '/config/database.php';

$allowedOrigins = array_map('trim', explode(',', Database::env(
    'CLIENT_ORIGIN',
    'http://localhost:8081,http://127.0.0.1:8081,http://localhost:8080,http://127.0.0.1:8080'
)));
$requestOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';

header('X-Served-By: NODO 2 - SERVIDOR (' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . ') @' . gethostname());
header('Access-Control-Expose-Headers: X-Served-By, X-Session-Token, X-User-Name, X-User-Role');
header('Vary: Origin');

if ($requestOrigin !== '' && in_array($requestOrigin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $requestOrigin);
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-Requested-With, X-Session-Token');
    header('Access-Control-Max-Age: 600');
}

// Preflight: el navegador pregunta si puede enviar la petición real
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Petición hecha por el cliente remoto (Nodo 1): se responde solo el contenido,
// sin el menú ni el pie de página, que ya tiene el cliente.
define('PARTIAL_RESPONSE', ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'ClienteGimnasio');

// Autocarga de clases
spl_autoload_register(function ($class) {
    $paths = [
        BASE_PATH . '/models/' . $class . '.php',
        BASE_PATH . '/controllers/' . $class . '.php',
        BASE_PATH . '/config/' . $class . '.php'
    ];
    
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            break;
        }
    }
});

// SERVIDOR: Inicia la sesión del usuario (en modo dos nodos reutiliza el token del Nodo 1)
Auth::boot(PARTIAL_RESPONSE);

// SERVIDOR: Obtiene parámetros de la petición HTTP del CLIENTE
$controllerName = $_GET['controller'] ?? (Auth::check() ? 'dashboard' : 'home');
$action = $_GET['action'] ?? 'index';

// SERVIDOR: Mapea nombres de controladores a clases
$controllers = [
    'home' => 'HomeController',
    'auth' => 'AuthController',
    'user' => 'UserController',
    'dashboard' => 'DashboardController',
    'member' => 'MemberController',
    'class' => 'ClassController',
    'payment' => 'PaymentController',
    'instructor' => 'InstructorController',
    'service' => 'ServiceController',
    'locker' => 'LockerController',
    'routine' => 'RoutineController',
    'diet' => 'DietController',
    'access' => 'AccessController',
    'product' => 'ProductController'
];

// SERVIDOR: Solo estas acciones pueden invocarse desde el CLIENTE
$allowedActions = ['index', 'create', 'store', 'edit', 'update', 'delete', 'login', 'logout'];
if (!in_array($action, $allowedActions, true)) {
    die('Acción no permitida');
}

// SERVIDOR: Valida que el controlador existe
if (!isset($controllers[$controllerName])) {
    die('Controlador no encontrado');
}

$controllerClass = $controllers[$controllerName];

// SERVIDOR: Control de acceso. Todo exige sesión salvo la portada pública y el login; luego se valida el rol.
if (!in_array($controllerName, ['auth', 'home'], true)) {
    if (!Auth::check()) {
        header('Location: /index.php?controller=auth&action=login');
        exit;
    }
    if (!Auth::can($controllerName, $action)) {
        http_response_code(403);
        require BASE_PATH . '/views/auth/forbidden.php';
        exit;
    }
}

// SERVIDOR: Valida que la clase del controlador existe
if (!class_exists($controllerClass)) {
    die('Clase del controlador no encontrada: ' . $controllerClass);
}

// SERVIDOR: Crea instancia del controlador y ejecuta la acción
try {
    $controller = new $controllerClass();
    
    // SERVIDOR: Valida que el método existe
    if (!method_exists($controller, $action)) {
        die('Acción no encontrada: ' . $action);
    }
    
    // SERVIDOR: Ejecuta la acción del controlador
    // La acción puede:
    // - Acceder a modelos (base de datos)
    // - Generar vistas (HTML para el CLIENTE)
    // - Redirigir al CLIENTE a otra página
    $controller->$action();
    
} catch (Throwable $e) {
    // SERVIDOR: Maneja errores y envía respuesta al CLIENTE
    die('Error del servidor: ' . $e->getMessage());
}

