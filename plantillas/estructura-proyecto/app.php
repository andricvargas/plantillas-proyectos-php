<?php
/**
 * Bootstrap - Inicialización de Aplicación
 * Archivo de configuración centralizada
 * 
 * @author Tu Nombre
 * @version 1.0
 * @date 2025
 */

// Cargar variables de entorno
if (file_exists(__DIR__ . '/../.env')) {
    $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            $_ENV[trim($name)] = trim($value);
        }
    }
}

// Configurar zona horaria
date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'America/Lima');

// Configurar sesión
ini_set('session.cookie_httponly', $_ENV['SESSION_HTTP_ONLY'] ?? '1');
ini_set('session.cookie_secure', $_ENV['SESSION_SECURE'] ?? '0');
ini_set('session.gc_maxlifetime', ($_ENV['SESSION_LIFETIME'] ?? 120) * 60);

// Iniciar sesión
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cargar autoloader de Composer
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

// Cargar funciones globales
require_once __DIR__ . '/Config/Config.php';

// Cargar configuración de aplicación
require_once __DIR__ . '/Config/Application.php';

// Inicializar aplicación
use App\Config\Application;
Application::init();
