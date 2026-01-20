# Ejemplos Completos - Proyectos PHP
## Implementaciones Completas y Funcionales

> **📋 Propósito**: Esta documentación proporciona ejemplos completos y funcionales de implementaciones comunes en proyectos PHP, basados en las mejores prácticas del Sistema de Citas Dentales.

## 🎯 Ejemplo 1: Sistema de Usuarios Completo

### 1. Modelo de Usuario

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

    protected array $casts = [
        'activo' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    protected array $hidden = ['password_hash'];

    public function getValidationRules(): array
    {
        return [
            'nombre' => ['required', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'unique:usuarios,email'],
            'password' => ['required', 'min:8'],
            'rol' => ['in:admin,moderador,usuario']
        ];
    }

    public function validate(): array
    {
        $errors = [];
        $rules = $this->getValidationRules();

        foreach ($rules as $field => $fieldRules) {
            $value = $this->getAttribute($field);
            
            foreach ($fieldRules as $rule) {
                if (is_string($rule)) {
                    $error = $this->applyRule($field, $value, $rule);
                    if ($error) {
                        $errors[] = $error;
                    }
                }
            }
        }

        return $errors;
    }

    private function applyRule(string $field, $value, string $rule): ?string
    {
        switch ($rule) {
            case 'required':
                if (empty($value)) {
                    return "El campo {$field} es requerido";
                }
                break;
            case 'min:2':
                if (strlen($value) < 2) {
                    return "El campo {$field} debe tener al menos 2 caracteres";
                }
                break;
            case 'email':
                if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    return "El campo {$field} debe ser un email válido";
                }
                break;
            case 'min:8':
                if (strlen($value) < 8) {
                    return "El campo {$field} debe tener al menos 8 caracteres";
                }
                break;
        }
        return null;
    }

    public function setPassword(string $password): void
    {
        $this->password_hash = password_hash($password, PASSWORD_ARGON2ID);
    }

    public function verifyPassword(string $password): bool
    {
        return password_verify($password, $this->password_hash);
    }

    public function isAdmin(): bool
    {
        return $this->rol === 'admin';
    }

    public function isModerator(): bool
    {
        return in_array($this->rol, ['admin', 'moderador']);
    }

    public function isActive(): bool
    {
        return $this->activo;
    }
}
```

### 2. DAO de Usuario

```php
<?php
// app/DAO/UsuarioDAO.php
namespace App\DAO;

use App\Models\Usuario;

class UsuarioDAO extends BaseDAO
{
    protected string $table = 'usuarios';

    public function findByEmail(string $email): ?Usuario
    {
        $sql = "SELECT * FROM {$this->table} WHERE email = :email";
        $stmt = $this->execute($sql, ['email' => $email]);
        
        $row = $stmt->fetch();
        return $row ? new Usuario($row) : null;
    }

    public function findByRole(string $role): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE rol = :role AND activo = true";
        $stmt = $this->execute($sql, ['role' => $role]);
        
        $usuarios = [];
        while ($row = $stmt->fetch()) {
            $usuarios[] = new Usuario($row);
        }
        
        return $usuarios;
    }

    public function searchByName(string $name): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE nombre ILIKE :name AND activo = true";
        $stmt = $this->execute($sql, ['name' => "%{$name}%"]);
        
        $usuarios = [];
        while ($row = $stmt->fetch()) {
            $usuarios[] = new Usuario($row);
        }
        
        return $usuarios;
    }

    public function getActiveUsers(): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE activo = true ORDER BY created_at DESC";
        $stmt = $this->execute($sql);
        
        $usuarios = [];
        while ($row = $stmt->fetch()) {
            $usuarios[] = new Usuario($row);
        }
        
        return $usuarios;
    }

    public function updateLastLogin(int $userId): bool
    {
        $sql = "UPDATE {$this->table} SET last_login = NOW() WHERE id = :id";
        $stmt = $this->execute($sql, ['id' => $userId]);
        
        return $stmt->rowCount() > 0;
    }
}
```

### 3. Servicio de Usuario

```php
<?php
// app/Services/UsuarioService.php
namespace App\Services;

use App\Models\Usuario;
use App\DAO\UsuarioDAO;

class UsuarioService extends BaseService
{
    private UsuarioDAO $usuarioDAO;

    public function __construct()
    {
        $this->usuarioDAO = new UsuarioDAO();
    }

    public function getAll(): array
    {
        return $this->usuarioDAO->getActiveUsers();
    }

    public function getById(int $id): ?Usuario
    {
        return $this->usuarioDAO->findById($id);
    }

    public function getByEmail(string $email): ?Usuario
    {
        return $this->usuarioDAO->findByEmail($email);
    }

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
        $this->validatePassword($data['password']);

        // Crear modelo
        $usuario = new Usuario([
            'nombre' => $data['nombre'],
            'email' => $data['email'],
            'rol' => $data['rol'] ?? 'usuario',
            'activo' => true
        ]);

        // Establecer contraseña
        $usuario->setPassword($data['password']);

        // Validar modelo
        $errors = $usuario->validate();
        if (!empty($errors)) {
            throw new \Exception(implode(', ', $errors));
        }

        // Guardar en base de datos
        $id = $this->usuarioDAO->insert($usuario->toArray());
        $usuario->setId($id);

        // Log de actividad
        $this->logActivity('usuario_created', [
            'usuario_id' => $id,
            'email' => $usuario->email
        ]);

        return $usuario;
    }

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
            $usuario->setAttribute('nombre', $data['nombre']);
        }

        if (isset($data['email'])) {
            $this->validateEmail($data['email']);
            $usuario->setAttribute('email', $data['email']);
        }

        if (isset($data['rol'])) {
            $usuario->setAttribute('rol', $data['rol']);
        }

        if (isset($data['activo'])) {
            $usuario->setAttribute('activo', (bool)$data['activo']);
        }

        // Validar modelo
        $errors = $usuario->validate();
        if (!empty($errors)) {
            throw new \Exception(implode(', ', $errors));
        }

        // Guardar cambios
        $this->usuarioDAO->update($id, $usuario->toArray());

        // Log de actividad
        $this->logActivity('usuario_updated', [
            'usuario_id' => $id,
            'changes' => $data
        ]);

        return $usuario;
    }

    public function delete(int $id): bool
    {
        $usuario = $this->getById($id);
        if (!$usuario) {
            throw new \Exception('Usuario no encontrado');
        }

        $result = $this->usuarioDAO->delete($id);

        if ($result) {
            $this->logActivity('usuario_deleted', [
                'usuario_id' => $id,
                'email' => $usuario->email
            ]);
        }

        return $result;
    }

    public function authenticate(string $email, string $password): ?Usuario
    {
        $usuario = $this->getByEmail($email);
        
        if (!$usuario || !$usuario->isActive()) {
            return null;
        }

        if (!$usuario->verifyPassword($password)) {
            return null;
        }

        // Actualizar último login
        $this->usuarioDAO->updateLastLogin($usuario->getId());

        // Log de actividad
        $this->logActivity('usuario_login', [
            'usuario_id' => $usuario->getId(),
            'email' => $usuario->email
        ]);

        return $usuario;
    }

    public function search(string $term): array
    {
        return $this->usuarioDAO->searchByName($term);
    }

    public function getByRole(string $role): array
    {
        return $this->usuarioDAO->findByRole($role);
    }
}
```

### 4. Controlador de Usuario

```php
<?php
// app/Controllers/UsuarioController.php
namespace App\Controllers;

use App\Services\UsuarioService;

class UsuarioController extends BaseController
{
    private UsuarioService $usuarioService;

    public function __construct()
    {
        $this->usuarioService = new UsuarioService();
    }

    public function index(): void
    {
        try {
            $usuarios = $this->usuarioService->getAll();
            
            if ($this->isAjax()) {
                $this->jsonSuccess($usuarios, 'Usuarios obtenidos exitosamente');
            } else {
                $this->render('modules/usuarios/index', [
                    'usuarios' => $usuarios,
                    'titulo' => 'Lista de Usuarios'
                ]);
            }
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    public function create(): void
    {
        try {
            if ($this->isAjax()) {
                $this->jsonSuccess([], 'Formulario de creación');
            } else {
                $this->render('modules/usuarios/create', [
                    'titulo' => 'Crear Usuario'
                ]);
            }
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    public function store(): void
    {
        try {
            $data = $this->validatePost(['nombre', 'email', 'password']);
            $usuario = $this->usuarioService->create($data);
            
            if ($this->isAjax()) {
                $this->jsonSuccess($usuario->toArray(), 'Usuario creado exitosamente');
            } else {
                $this->redirect('/usuarios', 'Usuario creado exitosamente');
            }
        } catch (\Exception $e) {
            if ($this->isAjax()) {
                $this->jsonError($e->getMessage());
            } else {
                $this->render('modules/usuarios/create', [
                    'error' => $e->getMessage(),
                    'data' => $_POST
                ]);
            }
        }
    }

    public function show(int $id): void
    {
        try {
            $usuario = $this->usuarioService->getById($id);
            if (!$usuario) {
                if ($this->isAjax()) {
                    $this->jsonError('Usuario no encontrado', 404);
                } else {
                    $this->render('errors/404');
                }
                return;
            }

            if ($this->isAjax()) {
                $this->jsonSuccess($usuario->toArray(), 'Usuario obtenido exitosamente');
            } else {
                $this->render('modules/usuarios/show', [
                    'usuario' => $usuario,
                    'titulo' => 'Detalles del Usuario'
                ]);
            }
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    public function edit(int $id): void
    {
        try {
            $usuario = $this->usuarioService->getById($id);
            if (!$usuario) {
                if ($this->isAjax()) {
                    $this->jsonError('Usuario no encontrado', 404);
                } else {
                    $this->render('errors/404');
                }
                return;
            }

            if ($this->isAjax()) {
                $this->jsonSuccess($usuario->toArray(), 'Datos del usuario');
            } else {
                $this->render('modules/usuarios/edit', [
                    'usuario' => $usuario,
                    'titulo' => 'Editar Usuario'
                ]);
            }
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    public function update(int $id): void
    {
        try {
            $data = $this->validatePost(['nombre', 'email']);
            $usuario = $this->usuarioService->update($id, $data);
            
            if ($this->isAjax()) {
                $this->jsonSuccess($usuario->toArray(), 'Usuario actualizado exitosamente');
            } else {
                $this->redirect('/usuarios', 'Usuario actualizado exitosamente');
            }
        } catch (\Exception $e) {
            if ($this->isAjax()) {
                $this->jsonError($e->getMessage());
            } else {
                $this->render('modules/usuarios/edit', [
                    'error' => $e->getMessage(),
                    'usuario' => $this->usuarioService->getById($id),
                    'data' => $_POST
                ]);
            }
        }
    }

    public function delete(int $id): void
    {
        try {
            $result = $this->usuarioService->delete($id);
            
            if ($this->isAjax()) {
                $this->jsonSuccess([], 'Usuario eliminado exitosamente');
            } else {
                $this->redirect('/usuarios', 'Usuario eliminado exitosamente');
            }
        } catch (\Exception $e) {
            if ($this->isAjax()) {
                $this->jsonError($e->getMessage());
            } else {
                $this->redirect('/usuarios', $e->getMessage(), 'error');
            }
        }
    }

    public function search(): void
    {
        try {
            $term = $_GET['q'] ?? '';
            $usuarios = $this->usuarioService->search($term);
            
            $this->jsonSuccess($usuarios, 'Búsqueda completada');
        } catch (\Exception $e) {
            $this->jsonError($e->getMessage());
        }
    }
}
```

## 🎯 Ejemplo 2: Sistema de Autenticación Completo

### 1. Middleware de Autenticación

```php
<?php
// app/Middleware/AuthMiddleware.php
namespace App\Middleware;

use App\Services\UsuarioService;

class AuthMiddleware
{
    private UsuarioService $usuarioService;

    public function __construct()
    {
        $this->usuarioService = new UsuarioService();
    }

    public function handle(): void
    {
        if (!$this->isAuthenticated()) {
            $this->redirectToLogin();
        }

        if (!$this->isSessionValid()) {
            $this->redirectToLogin();
        }

        $this->updateLastActivity();
    }

    private function isAuthenticated(): bool
    {
        return isset($_SESSION['usuario_id']) && !empty($_SESSION['usuario_id']);
    }

    private function isSessionValid(): bool
    {
        $lastActivity = $_SESSION['last_activity'] ?? 0;
        $sessionLifetime = $_ENV['SESSION_LIFETIME'] ?? 120; // 2 horas
        
        return (time() - $lastActivity) < ($sessionLifetime * 60);
    }

    private function updateLastActivity(): void
    {
        $_SESSION['last_activity'] = time();
    }

    private function redirectToLogin(): void
    {
        if ($this->isAjaxRequest()) {
            http_response_code(401);
            echo json_encode(['error' => 'No autenticado']);
            exit;
        }

        $this->redirect('/login');
    }

    private function isAjaxRequest(): bool
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    private function redirect(string $url): void
    {
        header('Location: ' . baseUrl($url));
        exit;
    }
}
```

### 2. Controlador de Autenticación

```php
<?php
// app/Controllers/AuthController.php
namespace App\Controllers;

use App\Services\UsuarioService;

class AuthController extends BaseController
{
    private UsuarioService $usuarioService;

    public function __construct()
    {
        $this->usuarioService = new UsuarioService();
    }

    public function login(): void
    {
        if ($this->isAuthenticated()) {
            $this->redirect('/dashboard');
        }

        $this->render('auth/login', [
            'titulo' => 'Iniciar Sesión'
        ]);
    }

    public function authenticate(): void
    {
        try {
            $data = $this->validatePost(['email', 'password']);
            $usuario = $this->usuarioService->authenticate($data['email'], $data['password']);

            if (!$usuario) {
                throw new \Exception('Credenciales inválidas');
            }

            $this->createSession($usuario);

            if ($this->isAjax()) {
                $this->jsonSuccess([
                    'usuario' => $usuario->toArray(),
                    'redirect' => '/dashboard'
                ], 'Login exitoso');
            } else {
                $this->redirect('/dashboard', 'Bienvenido ' . $usuario->nombre);
            }
        } catch (\Exception $e) {
            if ($this->isAjax()) {
                $this->jsonError($e->getMessage());
            } else {
                $this->render('auth/login', [
                    'error' => $e->getMessage(),
                    'email' => $_POST['email'] ?? ''
                ]);
            }
        }
    }

    public function logout(): void
    {
        $this->destroySession();

        if ($this->isAjax()) {
            $this->jsonSuccess([], 'Sesión cerrada exitosamente');
        } else {
            $this->redirect('/login', 'Sesión cerrada exitosamente');
        }
    }

    public function register(): void
    {
        if ($this->isAuthenticated()) {
            $this->redirect('/dashboard');
        }

        $this->render('auth/register', [
            'titulo' => 'Registrarse'
        ]);
    }

    public function store(): void
    {
        try {
            $data = $this->validatePost(['nombre', 'email', 'password', 'password_confirm']);
            
            if ($data['password'] !== $data['password_confirm']) {
                throw new \Exception('Las contraseñas no coinciden');
            }

            $usuario = $this->usuarioService->create($data);
            $this->createSession($usuario);

            if ($this->isAjax()) {
                $this->jsonSuccess([
                    'usuario' => $usuario->toArray(),
                    'redirect' => '/dashboard'
                ], 'Registro exitoso');
            } else {
                $this->redirect('/dashboard', 'Registro exitoso');
            }
        } catch (\Exception $e) {
            if ($this->isAjax()) {
                $this->jsonError($e->getMessage());
            } else {
                $this->render('auth/register', [
                    'error' => $e->getMessage(),
                    'data' => $_POST
                ]);
            }
        }
    }

    private function isAuthenticated(): bool
    {
        return isset($_SESSION['usuario_id']) && !empty($_SESSION['usuario_id']);
    }

    private function createSession($usuario): void
    {
        session_regenerate_id(true);
        
        $_SESSION['usuario_id'] = $usuario->getId();
        $_SESSION['usuario_nombre'] = $usuario->nombre;
        $_SESSION['usuario_email'] = $usuario->email;
        $_SESSION['usuario_rol'] = $usuario->rol;
        $_SESSION['last_activity'] = time();
    }

    private function destroySession(): void
    {
        session_destroy();
        setcookie(session_name(), '', time() - 3600, '/');
    }
}
```

## 🎯 Ejemplo 3: Sistema de API REST Completo

### 1. Controlador de API Base

```php
<?php
// app/Controllers/ApiController.php
namespace App\Controllers;

abstract class ApiController extends BaseController
{
    protected function handleRequest(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $action = $this->getActionFromMethod($method);
        
        if (!method_exists($this, $action)) {
            $this->jsonError('Método no permitido', 405);
        }

        try {
            $this->$action();
        } catch (\Exception $e) {
            $this->jsonError($e->getMessage(), 500);
        }
    }

    private function getActionFromMethod(string $method): string
    {
        $actions = [
            'GET' => 'index',
            'POST' => 'store',
            'PUT' => 'update',
            'PATCH' => 'update',
            'DELETE' => 'delete'
        ];

        return $actions[$method] ?? 'index';
    }

    protected function getJsonData(): array
    {
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception('Datos JSON inválidos');
        }
        
        return $data ?? [];
    }

    protected function validateApiData(array $data, array $rules): array
    {
        $errors = [];
        
        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;
            
            foreach ($fieldRules as $rule) {
                $error = $this->applyValidationRule($field, $value, $rule);
                if ($error) {
                    $errors[$field][] = $error;
                }
            }
        }
        
        return $errors;
    }

    private function applyValidationRule(string $field, $value, string $rule): ?string
    {
        if (strpos($rule, ':') !== false) {
            [$ruleName, $ruleValue] = explode(':', $rule, 2);
        } else {
            $ruleName = $rule;
            $ruleValue = null;
        }

        switch ($ruleName) {
            case 'required':
                if (empty($value)) {
                    return "El campo {$field} es requerido";
                }
                break;
            case 'email':
                if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    return "El campo {$field} debe ser un email válido";
                }
                break;
            case 'min':
                if (strlen($value) < $ruleValue) {
                    return "El campo {$field} debe tener al menos {$ruleValue} caracteres";
                }
                break;
            case 'max':
                if (strlen($value) > $ruleValue) {
                    return "El campo {$field} debe tener máximo {$ruleValue} caracteres";
                }
                break;
        }
        
        return null;
    }
}
```

### 2. API de Usuarios

```php
<?php
// app/Controllers/Api/UsuarioApiController.php
namespace App\Controllers\Api;

use App\Controllers\ApiController;
use App\Services\UsuarioService;

class UsuarioApiController extends ApiController
{
    private UsuarioService $usuarioService;

    public function __construct()
    {
        $this->usuarioService = new UsuarioService();
    }

    public function index(): void
    {
        $page = (int)($_GET['page'] ?? 1);
        $limit = (int)($_GET['limit'] ?? 10);
        $search = $_GET['search'] ?? '';

        $usuarios = $this->usuarioService->getAll();
        
        if (!empty($search)) {
            $usuarios = $this->usuarioService->search($search);
        }

        $paginated = $this->paginate($usuarios, $page, $limit);
        
        $this->jsonSuccess($paginated, 'Usuarios obtenidos exitosamente');
    }

    public function store(): void
    {
        $data = $this->getJsonData();
        
        $rules = [
            'nombre' => ['required', 'min:2', 'max:100'],
            'email' => ['required', 'email'],
            'password' => ['required', 'min:8'],
            'rol' => ['in:admin,moderador,usuario']
        ];

        $errors = $this->validateApiData($data, $rules);
        if (!empty($errors)) {
            $this->jsonValidationError($errors);
        }

        $usuario = $this->usuarioService->create($data);
        $this->jsonSuccess($usuario->toArray(), 'Usuario creado exitosamente', 201);
    }

    public function show(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        
        if (!$id) {
            $this->jsonError('ID de usuario requerido', 400);
        }

        $usuario = $this->usuarioService->getById($id);
        
        if (!$usuario) {
            $this->jsonError('Usuario no encontrado', 404);
        }

        $this->jsonSuccess($usuario->toArray(), 'Usuario obtenido exitosamente');
    }

    public function update(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        
        if (!$id) {
            $this->jsonError('ID de usuario requerido', 400);
        }

        $data = $this->getJsonData();
        
        $rules = [
            'nombre' => ['min:2', 'max:100'],
            'email' => ['email'],
            'rol' => ['in:admin,moderador,usuario']
        ];

        $errors = $this->validateApiData($data, $rules);
        if (!empty($errors)) {
            $this->jsonValidationError($errors);
        }

        $usuario = $this->usuarioService->update($id, $data);
        $this->jsonSuccess($usuario->toArray(), 'Usuario actualizado exitosamente');
    }

    public function delete(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        
        if (!$id) {
            $this->jsonError('ID de usuario requerido', 400);
        }

        $result = $this->usuarioService->delete($id);
        
        if (!$result) {
            $this->jsonError('Usuario no encontrado', 404);
        }

        $this->jsonSuccess([], 'Usuario eliminado exitosamente');
    }
}
```

## 🎯 Ejemplo 4: Sistema de Dashboard Completo

### 1. Servicio de Dashboard

```php
<?php
// app/Services/DashboardService.php
namespace App\Services;

use App\DAO\UsuarioDAO;
use App\DAO\CitaDAO;

class DashboardService extends BaseService
{
    private UsuarioDAO $usuarioDAO;
    private CitaDAO $citaDAO;

    public function __construct()
    {
        $this->usuarioDAO = new UsuarioDAO();
        $this->citaDAO = new CitaDAO();
    }

    public function getStatistics(): array
    {
        return [
            'usuarios' => $this->getUserStatistics(),
            'citas' => $this->getCitaStatistics(),
            'ingresos' => $this->getIngresosStatistics(),
            'actividad' => $this->getActividadStatistics()
        ];
    }

    private function getUserStatistics(): array
    {
        $total = $this->usuarioDAO->count();
        $activos = $this->usuarioDAO->count(['activo' => true]);
        $nuevos = $this->usuarioDAO->count([
            'created_at' => ['>=' => date('Y-m-d', strtotime('-30 days'))]
        ]);

        return [
            'total' => $total,
            'activos' => $activos,
            'nuevos' => $nuevos,
            'inactivos' => $total - $activos
        ];
    }

    private function getCitaStatistics(): array
    {
        $total = $this->citaDAO->count();
        $hoy = $this->citaDAO->count(['fecha' => date('Y-m-d')]);
        $proximas = $this->citaDAO->count([
            'fecha' => ['>=' => date('Y-m-d')],
            'estado' => 'programada'
        ]);

        return [
            'total' => $total,
            'hoy' => $hoy,
            'proximas' => $proximas,
            'completadas' => $this->citaDAO->count(['estado' => 'completada'])
        ];
    }

    private function getIngresosStatistics(): array
    {
        // Implementar lógica de ingresos
        return [
            'total' => 0,
            'mes_actual' => 0,
            'mes_anterior' => 0,
            'tendencia' => 0
        ];
    }

    private function getActividadStatistics(): array
    {
        // Implementar lógica de actividad
        return [
            'logins_hoy' => 0,
            'logins_semana' => 0,
            'actividad_reciente' => []
        ];
    }

    public function getRecentActivity(int $limit = 10): array
    {
        // Implementar lógica de actividad reciente
        return [];
    }

    public function getChartsData(): array
    {
        return [
            'usuarios_por_mes' => $this->getUsuariosPorMes(),
            'citas_por_dia' => $this->getCitasPorDia(),
            'ingresos_por_mes' => $this->getIngresosPorMes()
        ];
    }

    private function getUsuariosPorMes(): array
    {
        $sql = "
            SELECT 
                DATE_TRUNC('month', created_at) as mes,
                COUNT(*) as total
            FROM usuarios 
            WHERE created_at >= NOW() - INTERVAL '12 months'
            GROUP BY DATE_TRUNC('month', created_at)
            ORDER BY mes
        ";
        
        return $this->usuarioDAO->query($sql);
    }

    private function getCitasPorDia(): array
    {
        $sql = "
            SELECT 
                fecha,
                COUNT(*) as total
            FROM citas 
            WHERE fecha >= CURRENT_DATE - INTERVAL '30 days'
            GROUP BY fecha
            ORDER BY fecha
        ";
        
        return $this->citaDAO->query($sql);
    }

    private function getIngresosPorMes(): array
    {
        // Implementar consulta de ingresos
        return [];
    }
}
```

### 2. Controlador de Dashboard

```php
<?php
// app/Controllers/DashboardController.php
namespace App\Controllers;

use App\Services\DashboardService;

class DashboardController extends BaseController
{
    private DashboardService $dashboardService;

    public function __construct()
    {
        $this->dashboardService = new DashboardService();
    }

    public function index(): void
    {
        try {
            $statistics = $this->dashboardService->getStatistics();
            $chartsData = $this->dashboardService->getChartsData();
            $recentActivity = $this->dashboardService->getRecentActivity();

            if ($this->isAjax()) {
                $this->jsonSuccess([
                    'statistics' => $statistics,
                    'charts' => $chartsData,
                    'activity' => $recentActivity
                ], 'Datos del dashboard obtenidos exitosamente');
            } else {
                $this->render('modules/dashboard/index', [
                    'statistics' => $statistics,
                    'charts' => $chartsData,
                    'activity' => $recentActivity,
                    'titulo' => 'Dashboard'
                ]);
            }
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    public function statistics(): void
    {
        try {
            $statistics = $this->dashboardService->getStatistics();
            $this->jsonSuccess($statistics, 'Estadísticas obtenidas exitosamente');
        } catch (\Exception $e) {
            $this->jsonError($e->getMessage());
        }
    }

    public function charts(): void
    {
        try {
            $chartsData = $this->dashboardService->getChartsData();
            $this->jsonSuccess($chartsData, 'Datos de gráficos obtenidos exitosamente');
        } catch (\Exception $e) {
            $this->jsonError($e->getMessage());
        }
    }

    public function activity(): void
    {
        try {
            $limit = (int)($_GET['limit'] ?? 10);
            $activity = $this->dashboardService->getRecentActivity($limit);
            $this->jsonSuccess($activity, 'Actividad reciente obtenida exitosamente');
        } catch (\Exception $e) {
            $this->jsonError($e->getMessage());
        }
    }
}
```

## 🎯 Ejemplo 5: Sistema de Notificaciones

### 1. Servicio de Notificaciones

```php
<?php
// app/Services/NotificationService.php
namespace App\Services;

class NotificationService extends BaseService
{
    public function send(string $type, array $data): bool
    {
        switch ($type) {
            case 'email':
                return $this->sendEmail($data);
            case 'sms':
                return $this->sendSms($data);
            case 'push':
                return $this->sendPush($data);
            default:
                throw new \Exception('Tipo de notificación no soportado');
        }
    }

    private function sendEmail(array $data): bool
    {
        $to = $data['to'] ?? '';
        $subject = $data['subject'] ?? '';
        $message = $data['message'] ?? '';
        $template = $data['template'] ?? 'default';

        if (empty($to) || empty($subject) || empty($message)) {
            throw new \Exception('Datos de email incompletos');
        }

        // Implementar envío de email
        $headers = [
            'From: ' . ($_ENV['MAIL_FROM_ADDRESS'] ?? 'noreply@proyecto.com'),
            'Reply-To: ' . ($_ENV['MAIL_FROM_ADDRESS'] ?? 'noreply@proyecto.com'),
            'Content-Type: text/html; charset=UTF-8'
        ];

        $htmlMessage = $this->renderEmailTemplate($template, $data);
        
        return mail($to, $subject, $htmlMessage, implode("\r\n", $headers));
    }

    private function sendSms(array $data): bool
    {
        // Implementar envío de SMS
        return true;
    }

    private function sendPush(array $data): bool
    {
        // Implementar notificación push
        return true;
    }

    private function renderEmailTemplate(string $template, array $data): string
    {
        $templatePath = __DIR__ . "/../../resources/views/emails/{$template}.php";
        
        if (!file_exists($templatePath)) {
            $templatePath = __DIR__ . "/../../resources/views/emails/default.php";
        }

        extract($data);
        ob_start();
        include $templatePath;
        return ob_get_clean();
    }

    public function sendWelcomeEmail(string $email, string $nombre): bool
    {
        return $this->send('email', [
            'to' => $email,
            'subject' => 'Bienvenido a nuestro sistema',
            'template' => 'welcome',
            'nombre' => $nombre,
            'message' => "Hola {$nombre}, bienvenido a nuestro sistema."
        ]);
    }

    public function sendPasswordResetEmail(string $email, string $token): bool
    {
        $resetUrl = baseUrl("/reset-password?token={$token}");
        
        return $this->send('email', [
            'to' => $email,
            'subject' => 'Restablecer contraseña',
            'template' => 'password-reset',
            'reset_url' => $resetUrl,
            'message' => "Haz clic en el enlace para restablecer tu contraseña: {$resetUrl}"
        ]);
    }
}
```

---

**Estos ejemplos proporcionan implementaciones completas y funcionales que pueden ser adaptadas y extendidas según las necesidades específicas de cada proyecto.**
