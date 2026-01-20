# Guía de Inicio Rápido - Proyectos PHP
## Crear un Nuevo Proyecto en 15 Minutos

> **📋 Propósito**: Esta guía te permitirá crear un nuevo proyecto PHP con arquitectura MVC, seguridad integrada y documentación completa en menos de 15 minutos.

## 🚀 Paso 1: Preparar el Entorno (2 minutos)

### Requisitos Previos
- **PHP 8.2+** con extensiones: pdo, pdo_pgsql, json, mbstring
- **PostgreSQL 12+** o **MySQL 8+**
- **Composer** (gestor de dependencias PHP)
- **Git** (control de versiones)
- **Servidor web** (Apache/Nginx) o **XAMPP/WAMP**

### Verificar Instalación
```bash
# Verificar PHP
php --version

# Verificar Composer
composer --version

# Verificar Git
git --version

# Verificar PostgreSQL
psql --version
```

## 🏗️ Paso 2: Crear Estructura del Proyecto (3 minutos)

### 1. Crear Directorio del Proyecto
```bash
mkdir mi-nuevo-proyecto
cd mi-nuevo-proyecto
```

### 2. Copiar Estructura Base
```bash
# Copiar desde plantillas
cp -r ../plantillas/estructura-proyecto/* .

# O crear manualmente
mkdir -p {app/{Controllers,Services,Models,DAO,Helpers,Middleware,Config,Routes},public/{css,js,images},resources/views/{layouts,modules,errors},database,tests/{Unit,Integration},_Documentacion}
```

### 3. Inicializar Git
```bash
git init
git add .
git commit -m "Initial commit: Estructura base del proyecto"
```

## ⚙️ Paso 3: Configurar Dependencias (2 minutos)

### 1. Crear composer.json
```json
{
    "name": "mi-empresa/mi-proyecto",
    "description": "Descripción del proyecto",
    "type": "project",
    "require": {
        "php": ">=8.2",
        "ext-pdo": "*",
        "ext-json": "*",
        "ext-mbstring": "*"
    },
    "autoload": {
        "psr-4": {
            "App\\": "app/"
        }
    },
    "autoload-dev": {
        "psr-4": {
            "Tests\\": "tests/"
        }
    },
    "require-dev": {
        "phpunit/phpunit": "^10.0"
    }
}
```

### 2. Instalar Dependencias
```bash
composer install
```

## 🗄️ Paso 4: Configurar Base de Datos (3 minutos)

### 1. Crear Archivo .env
```env
# Base de Datos
DB_HOST=localhost
DB_PORT=5432
DB_DATABASE=mi_proyecto
DB_USERNAME=postgres
DB_PASSWORD=tu_password

# Aplicación
APP_NAME="Mi Proyecto"
APP_URL=http://localhost:8080/mi-proyecto/public
APP_DEBUG=true
APP_ENV=development
APP_TIMEZONE=America/Lima
APP_LOCALE=es

# Sesión
SESSION_LIFETIME=120
SESSION_SECURE=false
SESSION_HTTP_ONLY=true
```

### 2. Crear Base de Datos
```sql
-- PostgreSQL
CREATE DATABASE mi_proyecto;
CREATE USER mi_usuario WITH PASSWORD 'mi_password';
GRANT ALL PRIVILEGES ON DATABASE mi_proyecto TO mi_usuario;

-- MySQL
CREATE DATABASE mi_proyecto CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'mi_usuario'@'localhost' IDENTIFIED BY 'mi_password';
GRANT ALL PRIVILEGES ON mi_proyecto.* TO 'mi_usuario'@'localhost';
FLUSH PRIVILEGES;
```

### 3. Crear Tabla de Ejemplo
```sql
-- database/schema.sql
CREATE TABLE usuarios (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    rol VARCHAR(20) DEFAULT 'usuario',
    activo BOOLEAN DEFAULT true,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insertar usuario de prueba
INSERT INTO usuarios (nombre, email, password_hash, rol) 
VALUES ('Admin', 'admin@proyecto.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');
```

## 🎨 Paso 5: Implementar Funcionalidad Básica (5 minutos)

### 1. Crear BaseController
```php
<?php
// app/Controllers/BaseController.php
namespace App\Controllers;

class BaseController
{
    protected function render(string $view, array $data = []): void
    {
        extract($data);
        include __DIR__ . "/../../resources/views/{$view}.php";
    }

    protected function redirect(string $url): void
    {
        header("Location: {$url}");
        exit;
    }

    protected function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}
```

### 2. Crear HomeController
```php
<?php
// app/Controllers/HomeController.php
namespace App\Controllers;

class HomeController extends BaseController
{
    public function index(): void
    {
        $this->render('modules/home/index', [
            'titulo' => 'Bienvenido a Mi Proyecto',
            'mensaje' => '¡Proyecto creado exitosamente!'
        ]);
    }
}
```

### 3. Crear Router
```php
<?php
// app/Config/Router.php
namespace App\Config;

class Router
{
    private static $instance = null;
    private $routes = [];

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function get(string $path, callable $handler): void
    {
        $this->routes['GET'][$path] = $handler;
    }

    public function post(string $path, callable $handler): void
    {
        $this->routes['POST'][$path] = $handler;
    }

    public function resolve(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        
        // Remover subdirectorio si existe
        $path = str_replace('/mi-proyecto/public', '', $path);
        
        if (isset($this->routes[$method][$path])) {
            $handler = $this->routes[$method][$path];
            $handler();
        } else {
            $this->notFound();
        }
    }

    private function notFound(): void
    {
        http_response_code(404);
        include __DIR__ . '/../../resources/views/errors/404.php';
    }
}
```

### 4. Crear Front Controller
```php
<?php
// public/index.php
require_once __DIR__ . '/../app/Config/Router.php';

use App\Config\Router;
use App\Controllers\HomeController;

$router = Router::getInstance();

// Definir rutas
$router->get('/', function() {
    $controller = new HomeController();
    $controller->index();
});

$router->get('/api/status', function() {
    echo json_encode(['status' => 'ok', 'message' => 'API funcionando']);
});

// Resolver ruta
$router->resolve();
```

### 5. Crear Vista Principal
```php
<!-- resources/views/modules/home/index.php -->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titulo) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h1 class="h3 mb-0"><?= htmlspecialchars($titulo) ?></h1>
                    </div>
                    <div class="card-body">
                        <p class="lead"><?= htmlspecialchars($mensaje) ?></p>
                        <hr>
                        <h5>Próximos pasos:</h5>
                        <ul>
                            <li>Implementar autenticación</li>
                            <li>Crear modelos de datos</li>
                            <li>Agregar funcionalidades específicas</li>
                            <li>Implementar pruebas</li>
                        </ul>
                        <a href="/api/status" class="btn btn-success">Verificar API</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
```

### 6. Crear Vista de Error 404
```php
<!-- resources/views/errors/404.php -->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Página no encontrada</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6 text-center">
                <h1 class="display-1">404</h1>
                <h2>Página no encontrada</h2>
                <p>La página que buscas no existe.</p>
                <a href="/" class="btn btn-primary">Volver al inicio</a>
            </div>
        </div>
    </div>
</body>
</html>
```

## 🧪 Paso 6: Probar el Proyecto (2 minutos)

### 1. Configurar Servidor Web
```apache
# .htaccess en la raíz del proyecto
RewriteEngine On
RewriteRule ^$ public/ [L]
RewriteRule ^(.*)$ public/$1 [L]
```

### 2. Iniciar Servidor de Desarrollo
```bash
# Opción 1: Servidor PHP integrado
php -S localhost:8080 -t public/

# Opción 2: Con XAMPP/WAMP
# Colocar proyecto en htdocs y acceder via http://localhost/mi-proyecto/
```

### 3. Verificar Funcionamiento
- **Página principal**: `http://localhost:8080/`
- **API de estado**: `http://localhost:8080/api/status`
- **Error 404**: `http://localhost:8080/pagina-inexistente`

## 📚 Paso 7: Documentar el Proyecto (3 minutos)

### 1. Crear README.md
```markdown
# Mi Proyecto

## Descripción
Breve descripción del proyecto.

## Instalación
1. Clonar repositorio
2. Instalar dependencias: `composer install`
3. Configurar base de datos
4. Copiar `.env.example` a `.env`
5. Configurar variables de entorno

## Uso
- Página principal: `/`
- API de estado: `/api/status`

## Tecnologías
- PHP 8.2+
- PostgreSQL/MySQL
- Bootstrap 5
- Composer
```

### 2. Crear .env.example
```env
# Copiar a .env y configurar
DB_HOST=localhost
DB_PORT=5432
DB_DATABASE=mi_proyecto
DB_USERNAME=mi_usuario
DB_PASSWORD=mi_password

APP_NAME="Mi Proyecto"
APP_URL=http://localhost:8080
APP_DEBUG=true
```

## 🎯 Siguientes Pasos

### Funcionalidades Básicas
1. **Sistema de Usuarios**: Login, registro, perfiles
2. **CRUD Básico**: Crear, leer, actualizar, eliminar
3. **Validaciones**: Frontend y backend
4. **Seguridad**: CSRF, sanitización, autenticación

### Funcionalidades Avanzadas
1. **API REST**: Endpoints para aplicaciones móviles
2. **Dashboard**: Panel de control con estadísticas
3. **Reportes**: Generación de reportes PDF/Excel
4. **Notificaciones**: Sistema de notificaciones

### Mejoras de Calidad
1. **Testing**: Pruebas unitarias e integración
2. **Documentación**: API documentation con Swagger
3. **CI/CD**: Integración continua
4. **Monitoreo**: Logs y métricas

## 🚨 Solución de Problemas Comunes

### Error: "Class not found"
```bash
# Regenerar autoloader
composer dump-autoload
```

### Error: "Database connection failed"
```bash
# Verificar configuración en .env
# Verificar que la base de datos existe
# Verificar credenciales
```

### Error: "404 Not Found"
```bash
# Verificar configuración de .htaccess
# Verificar que el servidor web está configurado correctamente
# Verificar rutas en Router.php
```

## 📞 Soporte

- **Documentación**: Revisar guías en `guias/`
- **Plantillas**: Usar ejemplos en `plantillas/`
- **Ejemplos**: Consultar `documentacion/ejemplos-completos.md`

---

**Tiempo total estimado**: 15 minutos  
**Resultado**: Proyecto PHP funcional con arquitectura MVC básica
