# Mejores Prácticas - Desarrollo PHP
## Guía de Estándares y Convenciones

> **📋 Propósito**: Esta guía recopila las mejores prácticas para el desarrollo de aplicaciones PHP basadas en la experiencia del Sistema de Citas Dentales y estándares de la industria.

## 🎯 Principios Fundamentales

### 1. SOLID Principles
- **S** - Single Responsibility Principle
- **O** - Open/Closed Principle  
- **L** - Liskov Substitution Principle
- **I** - Interface Segregation Principle
- **D** - Dependency Inversion Principle

### 2. DRY (Don't Repeat Yourself)
- Evitar duplicación de código
- Crear funciones y clases reutilizables
- Usar herencia y composición

### 3. KISS (Keep It Simple, Stupid)
- Código simple y legible
- Evitar complejidad innecesaria
- Priorizar claridad sobre "inteligencia"

## 📝 Estándares de Código

### 1. PSR-12: Extended Coding Style Guide

#### Nomenclatura
```php
// Clases: PascalCase
class UsuarioController {}

// Métodos y variables: camelCase
public function obtenerUsuario($usuarioId) {}

// Constantes: UPPER_SNAKE_CASE
const MAX_INTENTOS_LOGIN = 3;

// Archivos: PascalCase para clases
// UsuarioController.php
```

#### Indentación y Espaciado
```php
<?php
// 4 espacios para indentación
class Ejemplo
{
    public function metodo($parametro)
    {
        if ($condicion) {
            $variable = 'valor';
            return $variable;
        }
        
        return null;
    }
}
```

#### Líneas y Longitud
```php
// Máximo 120 caracteres por línea
// Usar concatenación para líneas largas
$mensaje = 'Este es un mensaje muy largo que necesita ser dividido ' .
           'en múltiples líneas para mantener la legibilidad del código';

// Parámetros en múltiples líneas
public function crearUsuario(
    string $nombre,
    string $email,
    string $password,
    string $rol = 'usuario'
): Usuario {
    // implementación
}
```

### 2. Documentación de Código

#### PHPDoc para Clases
```php
<?php
/**
 * Controlador para gestión de usuarios
 * 
 * Maneja todas las operaciones CRUD relacionadas con usuarios
 * incluyendo autenticación, autorización y validaciones.
 * 
 * @author Tu Nombre <tu@email.com>
 * @version 1.0
 * @since 2025-01-01
 */
class UsuarioController extends BaseController
{
    // implementación
}
```

#### PHPDoc para Métodos
```php
/**
 * Crear un nuevo usuario en el sistema
 * 
 * Valida los datos de entrada, verifica que el email no esté
 * registrado y crea el usuario con contraseña hasheada.
 * 
 * @param array $data Datos del usuario (nombre, email, password, rol)
 * @return Usuario Usuario creado exitosamente
 * @throws ValidationException Si los datos no son válidos
 * @throws DuplicateEmailException Si el email ya está registrado
 * @since 1.0
 */
public function crearUsuario(array $data): Usuario
{
    // implementación
}
```

#### PHPDoc para Propiedades
```php
/**
 * Servicio de usuarios para lógica de negocio
 * 
 * @var UsuarioService
 */
private UsuarioService $usuarioService;

/**
 * Configuración de la aplicación
 * 
 * @var array
 */
protected array $config;
```

## 🏗️ Arquitectura y Diseño

### 1. Patrón MVC Estricto

#### Separación de Responsabilidades
```php
// ❌ MAL: Lógica de negocio en el controlador
class UsuarioController
{
    public function crear()
    {
        // Validación compleja en controlador
        if (empty($_POST['email']) || !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Email inválido');
        }
        
        // Lógica de negocio en controlador
        $passwordHash = password_hash($_POST['password'], PASSWORD_ARGON2ID);
        
        // Acceso directo a base de datos
        $pdo = new PDO($dsn, $user, $pass);
        $stmt = $pdo->prepare("INSERT INTO usuarios...");
    }
}

// ✅ BIEN: Separación correcta
class UsuarioController
{
    private UsuarioService $usuarioService;
    
    public function crear()
    {
        $data = $this->validatePost(['nombre', 'email', 'password']);
        $usuario = $this->usuarioService->crear($data);
        $this->redirect('/usuarios');
    }
}

class UsuarioService
{
    public function crear(array $data): Usuario
    {
        $this->validarDatos($data);
        $usuario = new Usuario($data);
        return $this->usuarioDAO->crear($usuario);
    }
}
```

### 2. Inyección de Dependencias

#### Constructor Injection
```php
<?php
class UsuarioController
{
    private UsuarioService $usuarioService;
    private LoggerInterface $logger;
    
    public function __construct(
        UsuarioService $usuarioService,
        LoggerInterface $logger
    ) {
        $this->usuarioService = $usuarioService;
        $this->logger = $logger;
    }
}
```

#### Service Container (Simple)
```php
<?php
class Container
{
    private array $services = [];
    
    public function get(string $className): object
    {
        if (!isset($this->services[$className])) {
            $this->services[$className] = $this->create($className);
        }
        
        return $this->services[$className];
    }
    
    private function create(string $className): object
    {
        $reflection = new ReflectionClass($className);
        $constructor = $reflection->getConstructor();
        
        if (!$constructor) {
            return new $className();
        }
        
        $parameters = $constructor->getParameters();
        $dependencies = [];
        
        foreach ($parameters as $parameter) {
            $type = $parameter->getType();
            if ($type && !$type->isBuiltin()) {
                $dependencies[] = $this->get($type->getName());
            }
        }
        
        return $reflection->newInstanceArgs($dependencies);
    }
}
```

## 🔒 Seguridad

### 1. Validación y Sanitización

#### Validación de Entrada
```php
<?php
class Validator
{
    public function validateEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    public function validatePassword(string $password): array
    {
        $errors = [];
        
        if (strlen($password) < 8) {
            $errors[] = 'La contraseña debe tener al menos 8 caracteres';
        }
        
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'La contraseña debe contener al menos una mayúscula';
        }
        
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'La contraseña debe contener al menos un número';
        }
        
        return $errors;
    }
    
    public function sanitizeString(string $input): string
    {
        return trim(htmlspecialchars($input, ENT_QUOTES, 'UTF-8'));
    }
}
```

#### Prepared Statements
```php
<?php
// ❌ MAL: Vulnerable a SQL Injection
$sql = "SELECT * FROM usuarios WHERE email = '{$_POST['email']}'";
$result = $pdo->query($sql);

// ✅ BIEN: Prepared Statements
$sql = "SELECT * FROM usuarios WHERE email = :email";
$stmt = $pdo->prepare($sql);
$stmt->execute(['email' => $_POST['email']]);
$result = $stmt->fetchAll();
```

### 2. Autenticación y Autorización

#### Hashing de Contraseñas
```php
<?php
class PasswordManager
{
    public function hash(string $password): string
    {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536, // 64 MB
            'time_cost' => 4,       // 4 iteraciones
            'threads' => 3          // 3 hilos
        ]);
    }
    
    public function verify(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }
}
```

#### Control de Sesiones
```php
<?php
class SessionManager
{
    public function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', '1');
            ini_set('session.cookie_secure', '1');
            ini_set('session.use_strict_mode', '1');
            session_start();
        }
    }
    
    public function regenerateId(): void
    {
        session_regenerate_id(true);
    }
    
    public function destroy(): void
    {
        session_destroy();
        setcookie(session_name(), '', time() - 3600, '/');
    }
}
```

### 3. Protección CSRF

```php
<?php
class CSRFProtection
{
    public function generateToken(): string
    {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        
        return $_SESSION['csrf_token'];
    }
    
    public function validateToken(string $token): bool
    {
        return isset($_SESSION['csrf_token']) && 
               hash_equals($_SESSION['csrf_token'], $token);
    }
}
```

## 🧪 Testing

### 1. Pruebas Unitarias

#### Estructura de Test
```php
<?php
namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Services\UsuarioService;
use App\DAO\UsuarioDAO;

class UsuarioServiceTest extends TestCase
{
    private UsuarioService $usuarioService;
    private UsuarioDAO $usuarioDAO;
    
    protected function setUp(): void
    {
        $this->usuarioDAO = $this->createMock(UsuarioDAO::class);
        $this->usuarioService = new UsuarioService($this->usuarioDAO);
    }
    
    public function testCrearUsuarioExitoso(): void
    {
        // Arrange
        $data = [
            'nombre' => 'Juan Pérez',
            'email' => 'juan@example.com',
            'password' => 'password123'
        ];
        
        $this->usuarioDAO
            ->expects($this->once())
            ->method('findByEmail')
            ->with('juan@example.com')
            ->willReturn(null);
            
        $this->usuarioDAO
            ->expects($this->once())
            ->method('create')
            ->willReturn(1);
        
        // Act
        $usuario = $this->usuarioService->crear($data);
        
        // Assert
        $this->assertInstanceOf(Usuario::class, $usuario);
        $this->assertEquals('Juan Pérez', $usuario->getNombre());
        $this->assertEquals('juan@example.com', $usuario->getEmail());
    }
    
    public function testCrearUsuarioConEmailDuplicado(): void
    {
        // Arrange
        $data = [
            'nombre' => 'Juan Pérez',
            'email' => 'juan@example.com',
            'password' => 'password123'
        ];
        
        $usuarioExistente = new Usuario(['id' => 1, 'email' => 'juan@example.com']);
        
        $this->usuarioDAO
            ->expects($this->once())
            ->method('findByEmail')
            ->with('juan@example.com')
            ->willReturn($usuarioExistente);
        
        // Act & Assert
        $this->expectException(DuplicateEmailException::class);
        $this->usuarioService->crear($data);
    }
}
```

### 2. Pruebas de Integración

```php
<?php
namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use PDO;

class UsuarioIntegrationTest extends TestCase
{
    private PDO $pdo;
    
    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->exec('
            CREATE TABLE usuarios (
                id INTEGER PRIMARY KEY,
                nombre VARCHAR(100),
                email VARCHAR(100) UNIQUE,
                password_hash VARCHAR(255)
            )
        ');
    }
    
    public function testCrearYRecuperarUsuario(): void
    {
        // Arrange
        $usuarioDAO = new UsuarioDAO($this->pdo);
        $usuarioService = new UsuarioService($usuarioDAO);
        
        $data = [
            'nombre' => 'Juan Pérez',
            'email' => 'juan@example.com',
            'password' => 'password123'
        ];
        
        // Act
        $usuario = $usuarioService->crear($data);
        $usuarioRecuperado = $usuarioService->obtenerPorId($usuario->getId());
        
        // Assert
        $this->assertNotNull($usuarioRecuperado);
        $this->assertEquals($usuario->getNombre(), $usuarioRecuperado->getNombre());
        $this->assertEquals($usuario->getEmail(), $usuarioRecuperado->getEmail());
    }
}
```

## 📊 Performance y Optimización

### 1. Consultas de Base de Datos

#### Índices Apropiados
```sql
-- Crear índices para consultas frecuentes
CREATE INDEX idx_usuarios_email ON usuarios(email);
CREATE INDEX idx_usuarios_activo ON usuarios(activo);
CREATE INDEX idx_citas_fecha ON citas(fecha_cita);
```

#### Consultas Optimizadas
```php
<?php
// ❌ MAL: N+1 queries
$usuarios = $usuarioDAO->findAll();
foreach ($usuarios as $usuario) {
    $citas = $citaDAO->findByUsuarioId($usuario->getId()); // N queries
}

// ✅ BIEN: JOIN o consulta optimizada
$sql = "
    SELECT u.*, COUNT(c.id) as total_citas 
    FROM usuarios u 
    LEFT JOIN citas c ON u.id = c.usuario_id 
    GROUP BY u.id
";
```

### 2. Caché

#### Caché de Aplicación
```php
<?php
class CacheManager
{
    private array $cache = [];
    
    public function get(string $key)
    {
        return $this->cache[$key] ?? null;
    }
    
    public function set(string $key, $value, int $ttl = 3600): void
    {
        $this->cache[$key] = [
            'value' => $value,
            'expires' => time() + $ttl
        ];
    }
    
    public function remember(string $key, callable $callback, int $ttl = 3600)
    {
        $cached = $this->get($key);
        if ($cached !== null) {
            return $cached;
        }
        
        $value = $callback();
        $this->set($key, $value, $ttl);
        return $value;
    }
}
```

### 3. Lazy Loading

```php
<?php
class Usuario
{
    private ?array $citas = null;
    private CitaDAO $citaDAO;
    
    public function getCitas(): array
    {
        if ($this->citas === null) {
            $this->citas = $this->citaDAO->findByUsuarioId($this->getId());
        }
        
        return $this->citas;
    }
}
```

## 📝 Logging y Monitoreo

### 1. Sistema de Logs

```php
<?php
class Logger
{
    private string $logFile;
    
    public function __construct(string $logFile = 'app.log')
    {
        $this->logFile = $logFile;
    }
    
    public function info(string $message, array $context = []): void
    {
        $this->log('INFO', $message, $context);
    }
    
    public function error(string $message, array $context = []): void
    {
        $this->log('ERROR', $message, $context);
    }
    
    private function log(string $level, string $message, array $context = []): void
    {
        $timestamp = date('Y-m-d H:i:s');
        $contextStr = !empty($context) ? ' ' . json_encode($context) : '';
        $logEntry = "[{$timestamp}] {$level}: {$message}{$contextStr}" . PHP_EOL;
        
        file_put_contents($this->logFile, $logEntry, FILE_APPEND | LOCK_EX);
    }
}
```

### 2. Manejo de Errores

```php
<?php
class ErrorHandler
{
    public function register(): void
    {
        set_error_handler([$this, 'handleError']);
        set_exception_handler([$this, 'handleException']);
        register_shutdown_function([$this, 'handleShutdown']);
    }
    
    public function handleError(int $severity, string $message, string $file, int $line): void
    {
        if (!(error_reporting() & $severity)) {
            return;
        }
        
        $this->logError("Error: {$message} in {$file} on line {$line}");
    }
    
    public function handleException(Throwable $exception): void
    {
        $this->logError("Uncaught exception: " . $exception->getMessage());
        $this->logError("Stack trace: " . $exception->getTraceAsString());
    }
    
    private function logError(string $message): void
    {
        error_log($message);
    }
}
```

## 🔧 Herramientas de Desarrollo

### 1. Composer Scripts

```json
{
    "scripts": {
        "test": "phpunit",
        "test-coverage": "phpunit --coverage-html coverage",
        "cs-check": "phpcs --standard=PSR12 app/",
        "cs-fix": "phpcbf --standard=PSR12 app/",
        "stan": "phpstan analyse app/ --level=8",
        "quality": [
            "@cs-check",
            "@stan",
            "@test"
        ]
    }
}
```

### 2. Git Hooks

```bash
#!/bin/sh
# .git/hooks/pre-commit

# Ejecutar verificaciones antes del commit
composer cs-check
composer stan
composer test

if [ $? -ne 0 ]; then
    echo "❌ Pre-commit checks failed. Please fix the issues before committing."
    exit 1
fi

echo "✅ Pre-commit checks passed."
```

## 📚 Recursos Adicionales

### Documentación Oficial
- [PHP Manual](https://www.php.net/manual/)
- [PSR Standards](https://www.php-fig.org/psr/)
- [PHPUnit Documentation](https://phpunit.readthedocs.io/)

### Herramientas Recomendadas
- **PHPStan**: Análisis estático
- **PHP CS Fixer**: Corrección automática de código
- **Xdebug**: Debugging y profiling
- **Composer**: Gestión de dependencias

### Libros Recomendados
- "Clean Code" - Robert C. Martin
- "PHP: The Right Way" - Josh Lockhart
- "Modern PHP" - Josh Lockhart

---

**Recuerda**: Las mejores prácticas evolucionan. Mantente actualizado con las últimas tendencias y estándares de la industria.
