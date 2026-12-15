<?php
/**
 * Configuración de Base de Datos
 * 
 * Este archivo maneja la conexión al servidor de base de datos PostgreSQL.
 * Demuestra la parte SERVIDOR de la arquitectura Cliente-Servidor.
 * Agregar configuraciones adicionales según sea necesario.
 */

class Database {
    private static $instance = null;
    private $connection;
    
    // Configuración de conexión - SERVIDOR
    // Nota: En macOS con Homebrew, PostgreSQL usa el usuario actual como superusuario
    // Se leen de variables de entorno (DB_HOST, DB_NAME, DB_USER, DB_PASS, DB_PORT);
    // si no existen se usan estos valores por defecto. Así no se guardan
    // contraseñas en el repositorio.
    // Orden de prioridad: variable de entorno > archivo .env (raíz del proyecto) > valor por defecto.
    private static $envFile = null;

    private static function env($key, $default) {
        $value = getenv($key);
        if ($value !== false && $value !== '') {
            return $value;
        }

        if (self::$envFile === null) {
            self::$envFile = [];
            $path = dirname(__DIR__) . '/.env';
            if (is_readable($path)) {
                foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                    $line = trim($line);
                    if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                        continue;
                    }
                    list($name, $val) = explode('=', $line, 2);
                    self::$envFile[trim($name)] = trim($val, " \t\"'");
                }
            }
        }

        return (isset(self::$envFile[$key]) && self::$envFile[$key] !== '') ? self::$envFile[$key] : $default;
    }
    
    /**
     * Constructor privado para implementar patrón Singleton
     * Solo permite una conexión a la base de datos
     */
    private function __construct() {
        try {
            $dsn = "pgsql:host=" . self::env('DB_HOST', 'localhost')
                 . ";port=" . self::env('DB_PORT', '5432')
                 . ";dbname=" . self::env('DB_NAME', 'gimnasio_db');
            $this->connection = new PDO($dsn, self::env('DB_USER', 'postgres'), self::env('DB_PASS', ''), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
        } catch (PDOException $e) {
            // No se muestran host/usuario al CLIENTE; el detalle queda en el log del servidor
            error_log('Error de conexión a la base de datos: ' . $e->getMessage());
            die('Error de conexión al servidor de base de datos. Revise la configuración (DB_USER, DB_PASS, DB_NAME).');
        }
    }
    
    /**
     * Obtiene la instancia única de la conexión (Singleton)
     * 
     * @return Database Instancia de la conexión
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Obtiene la conexión PDO
     * 
     * @return PDO Conexión a la base de datos
     */
    public function getConnection() {
        return $this->connection;
    }
    
    /**
     * Previene la clonación de la instancia
     */
    private function __clone() {}
    
    /**
     * Previene la deserialización de la instancia
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

