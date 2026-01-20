<?php
/**
 * Front Controller - Punto de Entrada Principal
 * Sistema de Gestión [Nombre del Proyecto]
 * 
 * @author Tu Nombre
 * @version 1.0
 * @date 2025
 */

// Asegurar que estamos en el directorio correcto
chdir(__DIR__);

// Cargar bootstrap centralizado
require_once __DIR__ . '/../app/app.php';

// Usar el sistema de enrutamiento
use App\Config\Router;

// Obtener instancia del router
$router = Router::getInstance();

// Resolver la petición
$router->resolve();
