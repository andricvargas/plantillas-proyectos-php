# Guía de Arquitectura MVC - Proyectos PHP
## Implementar Patrón Model-View-Controller Correctamente

> **📋 Propósito**: Esta guía explica cómo implementar una arquitectura MVC sólida y escalable en proyectos PHP, basada en las mejores prácticas del Sistema de Citas Dentales.

## 🏗️ Arquitectura MVC - Conceptos Fundamentales

### ¿Qué es MVC?
**MVC (Model-View-Controller)** es un patrón de arquitectura que separa la aplicación en tres componentes principales:

- **Model (Modelo)**: Lógica de datos y reglas de negocio
- **View (Vista)**: Interfaz de usuario y presentación
- **Controller (Controlador)**: Lógica de control y coordinación

### Beneficios del Patrón MVC
- ✅ **Separación de responsabilidades**: Cada componente tiene una función específica
- ✅ **Mantenibilidad**: Código más fácil de mantener y modificar
- ✅ **Escalabilidad**: Fácil agregar nuevas funcionalidades
- ✅ **Reutilización**: Componentes reutilizables en diferentes contextos
- ✅ **Testing**: Más fácil probar cada componente por separado

## 📁 Estructura de Directorios MVC

```
proyecto/
├── app/                          # Lógica de la aplicación
│   ├── Controllers/              # Controladores (C)
│   │   ├── BaseController.php    # Controlador base
│   │   ├── HomeController.php    # Controlador específico
│   │   └── [Modulo]Controller.php
│   ├── Models/                   # Modelos (M)
│   │   ├── BaseModel.php         # Modelo base
│   │   ├── Usuario.php           # Modelo específico
│   │   └── [Entidad].php
│   ├── Services/                 # Lógica de negocio
│   │   ├── BaseService.php       # Servicio base
│   │   ├── UsuarioService.php    # Servicio específico
│   │   └── [Modulo]Service.php
│   ├── DAO/                      # Acceso a datos
│   │   ├── BaseDAO.php           # DAO base
│   │   ├── UsuarioDAO.php        # DAO específico
│   │   └── [Entidad]DAO.php
│   ├── Helpers/                  # Helpers de vista
│   │   ├── BaseViewHelper.php    # Helper base
│   │   ├── UsuarioViewHelper.php # Helper específico
│   │   └── [Modulo]ViewHelper.php
│   ├── Middleware/               # Middleware
│   │   ├── AuthMiddleware.php    # Autenticación
│   │   ├── CSRFMiddleware.php    # Protección CSRF
│   │   └── [Funcionalidad]Middleware.php
│   ├── Config/                   # Configuración
│   │   ├── Database.php          # Configuración BD
│   │   ├── Router.php            # Enrutador
│   │   └── [Configuracion].php
│   └── Routes/                   # Definición de rutas
│       ├── WebRoutes.php         # Rutas web
│       ├── ApiRoutes.php         # Rutas API
│       └── [Modulo]Routes.php
├── resources/views/              # Vistas (V)
│   ├── layouts/                  # Layouts base
│   │   ├── main.php              # Layout principal
│   │   └── auth.php              # Layout autenticación
│   ├── modules/                  # Vistas por módulo
│   │   ├── home/                 # Vistas de inicio
│   │   ├── usuarios/             # Vistas de usuarios
│   │   └── [modulo]/             # Vistas específicas
│   └── errors/                   # Páginas de error
│       ├── 404.php               # Error 404
│       └── 500.php               # Error 500
├── public/                       # Archivos públicos
│   ├── index.php                 # Front Controller
│   ├── css/                      # Estilos CSS
│   ├── js/                       # JavaScript
│   └── images/                   # Imágenes
└── database/                     # Base de datos
    ├── migrations/               # Migraciones
    ├── seeds/                    # Datos de prueba
    └── schema.sql                # Esquema completo
```

## 🎯 Implementación por Capas

### 1. Capa de Controladores (Controllers)

#### Responsabilidades
- Recibir peticiones HTTP
- Validar datos de entrada
- Coordinar con servicios
- Devolver respuestas (HTML, JSON, etc.)

#### Patrón de Implementación
```php
<?php
// app/Controllers/BaseController.php
namespace App\Controllers;

abstract class BaseController
{
    /**
     * Renderizar vista
     */
    protected function render(string $view, array $data = []): void
    {
        extract($data);
        $viewPath = __DIR__ . "/../../resources/views/{$view}.php";
        
        if (!file_exists($viewPath)) {
            throw new \Exception("Vista no encontrada: {$view}");
        }
        
        include $viewPath;
    }

    /**
     * Redirigir a otra URL
     */
    protected function redirect(string $url): void
    {
        header("Location: {$url}");
        exit;
    }

    /**
     * Devolver respuesta JSON
     */
    protected function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    /**
     * Validar datos POST
     */
    protected function validatePost(array $required = []): array
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            throw new \Exception('Método no permitido');
        }

        $data = [];
        foreach ($required as $field) {
            if (!isset($_POST[$field]) || empty($_POST[$field])) {
                throw new \Exception("Campo requerido: {$field}");
            }
            $data[$field] = $_POST[$field];
        }

        return $data;
    }
}
```

#### Controlador Específico
```php
<?php
// app/Controllers/UsuarioController.php
namespace App\Controllers;

use App\Services\UsuarioService;
use App\Helpers\UsuarioViewHelper;

class UsuarioController extends BaseController
{
    private UsuarioService $usuarioService;

    public function __construct()
    {
        $this->usuarioService = new UsuarioService();
    }

    /**
     * Listar usuarios
     */
    public function index(): void
    {
        try {
            $usuarios = $this->usuarioService->getAll();
            $this->render('modules/usuarios/index', [
                'usuarios' => $usuarios,
                'titulo' => 'Lista de Usuarios'
            ]);
        } catch (\Exception $e) {
            $this->render('errors/500', [
                'mensaje' => $e->getMessage()
            ]);
        }
    }

    /**
     * Mostrar formulario de creación
     */
    public function create(): void
    {
        $this->render('modules/usuarios/create', [
            'titulo' => 'Crear Usuario'
        ]);
    }

    /**
     * Procesar creación de usuario
     */
    public function store(): void
    {
        try {
            $data = $this->validatePost(['nombre', 'email', 'password']);
            $usuario = $this->usuarioService->create($data);
            
            $this->redirect('/usuarios');
        } catch (\Exception $e) {
            $this->render('modules/usuarios/create', [
                'error' => $e->getMessage(),
                'data' => $_POST
            ]);
        }
    }

    /**
     * Mostrar usuario específico
     */
    public function show(int $id): void
    {
        try {
            $usuario = $this->usuarioService->getById($id);
            if (!$usuario) {
                $this->render('errors/404');
                return;
            }

            $this->render('modules/usuarios/show', [
                'usuario' => $usuario,
                'titulo' => 'Detalles del Usuario'
            ]);
        } catch (\Exception $e) {
            $this->render('errors/500', [
                'mensaje' => $e->getMessage()
            ]);
        }
    }

    /**
     * API: Obtener usuarios (AJAX)
     */
    public function apiIndex(): void
    {
        try {
            $usuarios = $this->usuarioService->getAll();
            $this->json([
                'success' => true,
                'data' => $usuarios
            ]);
        } catch (\Exception $e) {
            $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
```

### 2. Capa de Servicios (Services)

#### Responsabilidades
- Lógica de negocio
- Validaciones complejas
- Coordinación entre DAOs
- Transformación de datos

#### Patrón de Implementación
```php
<?php
// app/Services/BaseService.php
namespace App\Services;

abstract class BaseService
{
    /**
     * Validar datos requeridos
     */
    protected function validateRequired(array $data, array $required): void
    {
        foreach ($required as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new \Exception("Campo requerido: {$field}");
            }
        }
    }

    /**
     * Sanitizar datos
     */
    protected function sanitize(array $data): array
    {
        $sanitized = [];
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $sanitized[$key] = trim(htmlspecialchars($value, ENT_QUOTES, 'UTF-8'));
            } else {
                $sanitized[$key] = $value;
            }
        }
        return $sanitized;
    }

    /**
     * Validar email
     */
    protected function validateEmail(string $email): void
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \Exception('Email inválido');
        }
    }
}
```

#### Servicio Específico
```php
<?php
// app/Services/UsuarioService.php
namespace App\Services;

use App\DAO\UsuarioDAO;
use App\Models\Usuario;

class UsuarioService extends BaseService
{
    private UsuarioDAO $usuarioDAO;

    public function __construct()
    {
        $this->usuarioDAO = new UsuarioDAO();
    }

    /**
     * Obtener todos los usuarios
     */
    public function getAll(): array
    {
        return $this->usuarioDAO->findAll();
    }

    /**
     * Obtener usuario por ID
     */
    public function getById(int $id): ?Usuario
    {
        return $this->usuarioDAO->findById($id);
    }

    /**
     * Crear nuevo usuario
     */
    public function create(array $data): Usuario
    {
        // Validar datos requeridos
        $this->validateRequired($data, ['nombre', 'email', 'password']);

        // Sanitizar datos
        $data = $this->sanitize($data);

        // Validar email
        $this->validateEmail($data['email']);

        // Verificar si el email ya existe
        if ($this->usuarioDAO->findByEmail($data['email'])) {
            throw new \Exception('El email ya está registrado');
        }

        // Validar contraseña
        if (strlen($data['password']) < 8) {
            throw new \Exception('La contraseña debe tener al menos 8 caracteres');
        }

        // Crear modelo
        $usuario = new Usuario([
            'nombre' => $data['nombre'],
            'email' => $data['email'],
            'password_hash' => password_hash($data['password'], PASSWORD_ARGON2ID),
            'rol' => $data['rol'] ?? 'usuario',
            'activo' => true
        ]);

        // Guardar en base de datos
        $id = $this->usuarioDAO->create($usuario);
        $usuario->setId($id);

        return $usuario;
    }

    /**
     * Actualizar usuario
     */
    public function update(int $id, array $data): Usuario
    {
        $usuario = $this->getById($id);
        if (!$usuario) {
            throw new \Exception('Usuario no encontrado');
        }

        // Sanitizar datos
        $data = $this->sanitize($data);

        // Actualizar campos si se proporcionan
        if (isset($data['nombre'])) {
            $usuario->setNombre($data['nombre']);
        }

        if (isset($data['email'])) {
            $this->validateEmail($data['email']);
            $usuario->setEmail($data['email']);
        }

        if (isset($data['rol'])) {
            $usuario->setRol($data['rol']);
        }

        // Guardar cambios
        $this->usuarioDAO->update($usuario);

        return $usuario;
    }

    /**
     * Eliminar usuario
     */
    public function delete(int $id): bool
    {
        $usuario = $this->getById($id);
        if (!$usuario) {
            throw new \Exception('Usuario no encontrado');
        }

        return $this->usuarioDAO->delete($id);
    }
}
```

### 3. Capa de Modelos (Models)

#### Responsabilidades
- Representar entidades del dominio
- Validaciones básicas
- Transformación de datos
- Lógica de entidad

#### Patrón de Implementación
```php
<?php
// app/Models/BaseModel.php
namespace App\Models;

abstract class BaseModel
{
    protected array $data = [];
    protected array $fillable = [];
    protected array $guarded = ['id', 'created_at', 'updated_at'];

    public function __construct(array $data = [])
    {
        $this->fill($data);
    }

    /**
     * Llenar modelo con datos
     */
    public function fill(array $data): void
    {
        foreach ($data as $key => $value) {
            if ($this->isFillable($key)) {
                $this->data[$key] = $value;
            }
        }
    }

    /**
     * Verificar si un campo es llenable
     */
    protected function isFillable(string $key): bool
    {
        if (!empty($this->fillable)) {
            return in_array($key, $this->fillable);
        }

        if (!empty($this->guarded)) {
            return !in_array($key, $this->guarded);
        }

        return true;
    }

    /**
     * Obtener valor de propiedad
     */
    public function __get(string $key)
    {
        return $this->data[$key] ?? null;
    }

    /**
     * Establecer valor de propiedad
     */
    public function __set(string $key, $value): void
    {
        if ($this->isFillable($key)) {
            $this->data[$key] = $value;
        }
    }

    /**
     * Convertir a array
     */
    public function toArray(): array
    {
        return $this->data;
    }

    /**
     * Validar modelo
     */
    abstract public function validate(): array;
}
```

#### Modelo Específico
```php
<?php
// app/Models/Usuario.php
namespace App\Models;

class Usuario extends BaseModel
{
    protected array $fillable = [
        'nombre', 'email', 'password_hash', 'rol', 'activo'
    ];

    protected array $guarded = ['id', 'created_at', 'updated_at'];

    /**
     * Obtener ID
     */
    public function getId(): ?int
    {
        return $this->data['id'] ?? null;
    }

    /**
     * Establecer ID
     */
    public function setId(int $id): void
    {
        $this->data['id'] = $id;
    }

    /**
     * Obtener nombre
     */
    public function getNombre(): string
    {
        return $this->data['nombre'] ?? '';
    }

    /**
     * Establecer nombre
     */
    public function setNombre(string $nombre): void
    {
        $this->data['nombre'] = trim($nombre);
    }

    /**
     * Obtener email
     */
    public function getEmail(): string
    {
        return $this->data['email'] ?? '';
    }

    /**
     * Establecer email
     */
    public function setEmail(string $email): void
    {
        $this->data['email'] = trim(strtolower($email));
    }

    /**
     * Obtener rol
     */
    public function getRol(): string
    {
        return $this->data['rol'] ?? 'usuario';
    }

    /**
     * Establecer rol
     */
    public function setRol(string $rol): void
    {
        $this->data['rol'] = $rol;
    }

    /**
     * Verificar si está activo
     */
    public function isActivo(): bool
    {
        return (bool)($this->data['activo'] ?? false);
    }

    /**
     * Establecer estado activo
     */
    public function setActivo(bool $activo): void
    {
        $this->data['activo'] = $activo;
    }

    /**
     * Verificar contraseña
     */
    public function verifyPassword(string $password): bool
    {
        $hash = $this->data['password_hash'] ?? '';
        return password_verify($password, $hash);
    }

    /**
     * Establecer contraseña
     */
    public function setPassword(string $password): void
    {
        $this->data['password_hash'] = password_hash($password, PASSWORD_ARGON2ID);
    }

    /**
     * Validar modelo
     */
    public function validate(): array
    {
        $errors = [];

        // Validar nombre
        if (empty($this->data['nombre'])) {
            $errors[] = 'El nombre es requerido';
        } elseif (strlen($this->data['nombre']) < 2) {
            $errors[] = 'El nombre debe tener al menos 2 caracteres';
        }

        // Validar email
        if (empty($this->data['email'])) {
            $errors[] = 'El email es requerido';
        } elseif (!filter_var($this->data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'El email no es válido';
        }

        // Validar rol
        $rolesValidos = ['admin', 'usuario', 'moderador'];
        if (!empty($this->data['rol']) && !in_array($this->data['rol'], $rolesValidos)) {
            $errors[] = 'El rol no es válido';
        }

        return $errors;
    }
}
```

### 4. Capa de Acceso a Datos (DAO)

#### Responsabilidades
- Interacción con base de datos
- Consultas SQL
- Mapeo de datos
- Transacciones

#### Patrón de Implementación
```php
<?php
// app/DAO/BaseDAO.php
namespace App\DAO;

use PDO;
use PDOException;

abstract class BaseDAO
{
    protected PDO $pdo;
    protected string $table;

    public function __construct()
    {
        $this->pdo = $this->getConnection();
    }

    /**
     * Obtener conexión a base de datos
     */
    private function getConnection(): PDO
    {
        $host = $_ENV['DB_HOST'] ?? 'localhost';
        $port = $_ENV['DB_PORT'] ?? '5432';
        $dbname = $_ENV['DB_DATABASE'] ?? 'proyecto';
        $username = $_ENV['DB_USERNAME'] ?? 'postgres';
        $password = $_ENV['DB_PASSWORD'] ?? '';

        $dsn = "pgsql:host={$host};port={$port};dbname={$dbname}";
        
        try {
            return new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
        } catch (PDOException $e) {
            throw new \Exception("Error de conexión: " . $e->getMessage());
        }
    }

    /**
     * Ejecutar consulta preparada
     */
    protected function execute(string $sql, array $params = []): \PDOStatement
    {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            throw new \Exception("Error en consulta: " . $e->getMessage());
        }
    }

    /**
     * Obtener último ID insertado
     */
    protected function getLastInsertId(): int
    {
        return (int)$this->pdo->lastInsertId();
    }
}
```

#### DAO Específico
```php
<?php
// app/DAO/UsuarioDAO.php
namespace App\DAO;

use App\Models\Usuario;

class UsuarioDAO extends BaseDAO
{
    protected string $table = 'usuarios';

    /**
     * Obtener todos los usuarios
     */
    public function findAll(): array
    {
        $sql = "SELECT * FROM {$this->table} ORDER BY created_at DESC";
        $stmt = $this->execute($sql);
        
        $usuarios = [];
        while ($row = $stmt->fetch()) {
            $usuarios[] = new Usuario($row);
        }
        
        return $usuarios;
    }

    /**
     * Obtener usuario por ID
     */
    public function findById(int $id): ?Usuario
    {
        $sql = "SELECT * FROM {$this->table} WHERE id = :id";
        $stmt = $this->execute($sql, ['id' => $id]);
        
        $row = $stmt->fetch();
        return $row ? new Usuario($row) : null;
    }

    /**
     * Obtener usuario por email
     */
    public function findByEmail(string $email): ?Usuario
    {
        $sql = "SELECT * FROM {$this->table} WHERE email = :email";
        $stmt = $this->execute($sql, ['email' => $email]);
        
        $row = $stmt->fetch();
        return $row ? new Usuario($row) : null;
    }

    /**
     * Crear usuario
     */
    public function create(Usuario $usuario): int
    {
        $data = $usuario->toArray();
        unset($data['id'], $data['created_at'], $data['updated_at']);

        $fields = array_keys($data);
        $placeholders = array_map(fn($field) => ":{$field}", $fields);

        $sql = "INSERT INTO {$this->table} (" . implode(', ', $fields) . ") 
                VALUES (" . implode(', ', $placeholders) . ")";

        $this->execute($sql, $data);
        return $this->getLastInsertId();
    }

    /**
     * Actualizar usuario
     */
    public function update(Usuario $usuario): bool
    {
        $data = $usuario->toArray();
        $id = $data['id'];
        unset($data['id'], $data['created_at'], $data['updated_at']);

        $fields = array_keys($data);
        $setClause = implode(', ', array_map(fn($field) => "{$field} = :{$field}", $fields));

        $sql = "UPDATE {$this->table} SET {$setClause}, updated_at = CURRENT_TIMESTAMP WHERE id = :id";
        
        $data['id'] = $id;
        $stmt = $this->execute($sql, $data);
        
        return $stmt->rowCount() > 0;
    }

    /**
     * Eliminar usuario
     */
    public function delete(int $id): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE id = :id";
        $stmt = $this->execute($sql, ['id' => $id]);
        
        return $stmt->rowCount() > 0;
    }
}
```

## 🔄 Flujo de Datos en MVC

### 1. Petición HTTP
```
Usuario → Front Controller (public/index.php) → Router
```

### 2. Enrutamiento
```
Router → Controller específico → Método del controlador
```

### 3. Procesamiento
```
Controller → Service → DAO → Database
```

### 4. Respuesta
```
Database → DAO → Service → Controller → View → Usuario
```

## 🎯 Mejores Prácticas

### 1. Separación de Responsabilidades
- **Controller**: Solo coordinación, no lógica de negocio
- **Service**: Lógica de negocio, validaciones complejas
- **Model**: Representación de entidad, validaciones básicas
- **DAO**: Solo acceso a datos, sin lógica de negocio

### 2. Manejo de Errores
```php
// En Controller
try {
    $resultado = $this->service->operacion($data);
    $this->json(['success' => true, 'data' => $resultado]);
} catch (ValidationException $e) {
    $this->json(['success' => false, 'errors' => $e->getErrors()], 400);
} catch (Exception $e) {
    $this->json(['success' => false, 'message' => 'Error interno'], 500);
}
```

### 3. Validaciones
- **Frontend**: Validaciones de UX (JavaScript)
- **Backend**: Validaciones de seguridad (PHP)
- **Base de datos**: Constraints y triggers

### 4. Seguridad
- **Prepared Statements**: Prevenir SQL injection
- **Sanitización**: Limpiar datos de entrada
- **Validación**: Verificar tipos y formatos
- **Autorización**: Control de acceso

## 📚 Siguientes Pasos

1. **Implementar Middleware**: Autenticación, CSRF, Rate Limiting
2. **Agregar Helpers**: Lógica de presentación reutilizable
3. **Crear Tests**: Pruebas unitarias e integración
4. **Documentar API**: Swagger/OpenAPI
5. **Optimizar Performance**: Caché, índices, consultas

---

**Resultado**: Arquitectura MVC sólida, escalable y mantenible
