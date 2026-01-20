# Guía de Seguridad - Proyectos PHP
## Implementar Medidas de Seguridad Robustas

> **📋 Propósito**: Esta guía proporciona un enfoque completo para implementar seguridad en aplicaciones PHP, basado en las mejores prácticas y la experiencia del Sistema de Citas Dentales.

## 🛡️ Principios de Seguridad

### 1. Defense in Depth (Defensa en Profundidad)
- Múltiples capas de seguridad
- No depender de una sola medida
- Validación en frontend Y backend

### 2. Least Privilege (Menor Privilegio)
- Usuarios con mínimos permisos necesarios
- Principio de "necesidad de saber"
- Separación de responsabilidades

### 3. Fail Secure (Fallar Seguro)
- En caso de error, el sistema debe ser seguro
- No exponer información sensible
- Logs de seguridad detallados

## 🔐 Autenticación y Autorización

### 1. Sistema de Autenticación Robusto

#### Hashing de Contraseñas
```php
<?php
class PasswordManager
{
    /**
     * Crear hash seguro de contraseña
     */
    public function hash(string $password): string
    {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536, // 64 MB
            'time_cost' => 4,       // 4 iteraciones
            'threads' => 3          // 3 hilos
        ]);
    }

    /**
     * Verificar contraseña
     */
    public function verify(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /**
     * Verificar si contraseña necesita actualización
     */
    public function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 3
        ]);
    }
}
```

#### Gestión de Sesiones Seguras
```php
<?php
class SecureSessionManager
{
    public function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            // Configuración segura de sesiones
            ini_set('session.cookie_httponly', '1');
            ini_set('session.cookie_secure', '1');
            ini_set('session.use_strict_mode', '1');
            ini_set('session.cookie_samesite', 'Strict');
            ini_set('session.gc_maxlifetime', 1800); // 30 minutos
            
            session_start();
            
            // Regenerar ID de sesión periódicamente
            $this->regenerateIdIfNeeded();
        }
    }

    public function regenerateId(): void
    {
        session_regenerate_id(true);
        $_SESSION['last_regeneration'] = time();
    }

    private function regenerateIdIfNeeded(): void
    {
        $lastRegen = $_SESSION['last_regeneration'] ?? 0;
        if (time() - $lastRegen > 300) { // 5 minutos
            $this->regenerateId();
        }
    }

    public function destroy(): void
    {
        session_destroy();
        setcookie(session_name(), '', time() - 3600, '/', '', true, true);
    }
}
```

### 2. Control de Acceso Basado en Roles (RBAC)

#### Definición de Roles y Permisos
```php
<?php
class RoleManager
{
    private array $roles = [
        'admin' => [
            'usuarios.create', 'usuarios.read', 'usuarios.update', 'usuarios.delete',
            'configuracion.read', 'configuracion.update',
            'reportes.read', 'reportes.export'
        ],
        'moderador' => [
            'usuarios.read', 'usuarios.update',
            'reportes.read'
        ],
        'usuario' => [
            'perfil.read', 'perfil.update'
        ]
    ];

    public function hasPermission(string $role, string $permission): bool
    {
        return in_array($permission, $this->roles[$role] ?? []);
    }

    public function getPermissions(string $role): array
    {
        return $this->roles[$role] ?? [];
    }
}
```

#### Middleware de Autorización
```php
<?php
class AuthorizationMiddleware
{
    private RoleManager $roleManager;

    public function __construct()
    {
        $this->roleManager = new RoleManager();
    }

    public function handle(string $requiredPermission): void
    {
        if (!isset($_SESSION['usuario_rol'])) {
            $this->denyAccess('No autenticado');
        }

        $userRole = $_SESSION['usuario_rol'];
        
        if (!$this->roleManager->hasPermission($userRole, $requiredPermission)) {
            $this->denyAccess('Sin permisos suficientes');
        }
    }

    private function denyAccess(string $reason): void
    {
        error_log("Acceso denegado: {$reason} - IP: {$_SERVER['REMOTE_ADDR']}");
        
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            http_response_code(403);
            echo json_encode(['error' => 'Acceso denegado']);
            exit;
        }
        
        header('HTTP/1.1 403 Forbidden');
        include 'errors/403.php';
        exit;
    }
}
```

## 🛡️ Protección contra Ataques Comunes

### 1. SQL Injection

#### Prepared Statements Obligatorios
```php
<?php
class SecureDatabase
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = $this->createConnection();
    }

    private function createConnection(): PDO
    {
        $dsn = "pgsql:host={$_ENV['DB_HOST']};port={$_ENV['DB_PORT']};dbname={$_ENV['DB_DATABASE']}";
        
        return new PDO($dsn, $_ENV['DB_USERNAME'], $_ENV['DB_PASSWORD'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false // Importante para seguridad
        ]);
    }

    public function query(string $sql, array $params = []): \PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function fetch(string $sql, array $params = []): ?array
    {
        $stmt = $this->query($sql, $params);
        return $stmt->fetch() ?: null;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }
}
```

### 2. Cross-Site Scripting (XSS)

#### Sanitización de Entrada
```php
<?php
class InputSanitizer
{
    public function sanitizeString(string $input): string
    {
        return trim(htmlspecialchars($input, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    public function sanitizeArray(array $data): array
    {
        $sanitized = [];
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $sanitized[$key] = $this->sanitizeString($value);
            } elseif (is_array($value)) {
                $sanitized[$key] = $this->sanitizeArray($value);
            } else {
                $sanitized[$key] = $value;
            }
        }
        return $sanitized;
    }

    public function sanitizeForOutput(string $input): string
    {
        return htmlspecialchars($input, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
```

#### Content Security Policy (CSP)
```php
<?php
class ContentSecurityPolicy
{
    public function setHeaders(): void
    {
        $csp = "default-src 'self'; " .
               "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; " .
               "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; " .
               "img-src 'self' data: https:; " .
               "font-src 'self' https://cdn.jsdelivr.net; " .
               "connect-src 'self'; " .
               "frame-ancestors 'none'; " .
               "base-uri 'self'; " .
               "form-action 'self'";

        header("Content-Security-Policy: {$csp}");
        header("X-Content-Type-Options: nosniff");
        header("X-Frame-Options: DENY");
        header("X-XSS-Protection: 1; mode=block");
    }
}
```

### 3. Cross-Site Request Forgery (CSRF)

#### Protección CSRF
```php
<?php
class CSRFProtection
{
    private const TOKEN_NAME = 'csrf_token';
    private const TOKEN_LIFETIME = 3600; // 1 hora

    public function generateToken(): string
    {
        if (!isset($_SESSION[self::TOKEN_NAME])) {
            $_SESSION[self::TOKEN_NAME] = bin2hex(random_bytes(32));
            $_SESSION[self::TOKEN_NAME . '_time'] = time();
        }
        
        return $_SESSION[self::TOKEN_NAME];
    }

    public function validateToken(string $token): bool
    {
        if (!isset($_SESSION[self::TOKEN_NAME])) {
            return false;
        }

        // Verificar expiración
        $tokenTime = $_SESSION[self::TOKEN_NAME . '_time'] ?? 0;
        if (time() - $tokenTime > self::TOKEN_LIFETIME) {
            $this->clearToken();
            return false;
        }

        return hash_equals($_SESSION[self::TOKEN_NAME], $token);
    }

    public function clearToken(): void
    {
        unset($_SESSION[self::TOKEN_NAME], $_SESSION[self::TOKEN_NAME . '_time']);
    }

    public function getTokenField(): string
    {
        $token = $this->generateToken();
        return "<input type=\"hidden\" name=\"" . self::TOKEN_NAME . "\" value=\"{$token}\">";
    }
}
```

### 4. Rate Limiting

#### Control de Límites de Solicitudes
```php
<?php
class RateLimiter
{
    private const DEFAULT_LIMIT = 100;
    private const DEFAULT_WINDOW = 3600; // 1 hora

    public function checkLimit(string $identifier, int $limit = null, int $window = null): bool
    {
        $limit = $limit ?? self::DEFAULT_LIMIT;
        $window = $window ?? self::DEFAULT_WINDOW;
        
        $key = "rate_limit:{$identifier}";
        $current = $this->getCurrentCount($key, $window);
        
        if ($current >= $limit) {
            $this->logRateLimitExceeded($identifier);
            return false;
        }
        
        $this->incrementCount($key, $window);
        return true;
    }

    private function getCurrentCount(string $key, int $window): int
    {
        $redis = $this->getRedis();
        $count = $redis->get($key);
        return $count ? (int)$count : 0;
    }

    private function incrementCount(string $key, int $window): void
    {
        $redis = $this->getRedis();
        $redis->multi();
        $redis->incr($key);
        $redis->expire($key, $window);
        $redis->exec();
    }

    private function logRateLimitExceeded(string $identifier): void
    {
        error_log("Rate limit exceeded for: {$identifier} - IP: {$_SERVER['REMOTE_ADDR']}");
    }
}
```

## 🔍 Validación y Filtrado de Datos

### 1. Validación de Entrada

#### Validador Robusto
```php
<?php
class InputValidator
{
    private array $errors = [];

    public function validate(array $data, array $rules): bool
    {
        $this->errors = [];
        
        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;
            $this->validateField($field, $value, $fieldRules);
        }
        
        return empty($this->errors);
    }

    private function validateField(string $field, $value, array $rules): void
    {
        foreach ($rules as $rule) {
            if (is_string($rule)) {
                $this->applyRule($field, $value, $rule);
            } elseif (is_array($rule)) {
                $ruleName = array_key_first($rule);
                $ruleParams = $rule[$ruleName];
                $this->applyRule($field, $value, $ruleName, $ruleParams);
            }
        }
    }

    private function applyRule(string $field, $value, string $rule, $params = null): void
    {
        switch ($rule) {
            case 'required':
                if (empty($value)) {
                    $this->addError($field, 'El campo es requerido');
                }
                break;
                
            case 'email':
                if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->addError($field, 'El email no es válido');
                }
                break;
                
            case 'min':
                if (strlen($value) < $params) {
                    $this->addError($field, "Mínimo {$params} caracteres");
                }
                break;
                
            case 'max':
                if (strlen($value) > $params) {
                    $this->addError($field, "Máximo {$params} caracteres");
                }
                break;
                
            case 'numeric':
                if (!is_numeric($value)) {
                    $this->addError($field, 'Debe ser un número');
                }
                break;
                
            case 'in':
                if (!in_array($value, $params)) {
                    $this->addError($field, 'Valor no válido');
                }
                break;
        }
    }

    private function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}
```

### 2. Filtrado de Archivos

#### Validador de Archivos
```php
<?php
class FileValidator
{
    private array $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx'];
    private int $maxSize = 5 * 1024 * 1024; // 5MB

    public function validateUpload(array $file): array
    {
        $errors = [];

        // Verificar errores de subida
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = $this->getUploadErrorMessage($file['error']);
            return $errors;
        }

        // Verificar tamaño
        if ($file['size'] > $this->maxSize) {
            $errors[] = 'El archivo es demasiado grande';
        }

        // Verificar tipo
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $this->allowedTypes)) {
            $errors[] = 'Tipo de archivo no permitido';
        }

        // Verificar contenido real del archivo
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!$this->isValidMimeType($mimeType)) {
            $errors[] = 'Tipo de archivo no válido';
        }

        return $errors;
    }

    private function isValidMimeType(string $mimeType): bool
    {
        $validMimes = [
            'image/jpeg', 'image/png', 'image/gif',
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ];

        return in_array($mimeType, $validMimes);
    }

    private function getUploadErrorMessage(int $error): string
    {
        $messages = [
            UPLOAD_ERR_INI_SIZE => 'El archivo excede el tamaño máximo permitido',
            UPLOAD_ERR_FORM_SIZE => 'El archivo excede el tamaño máximo del formulario',
            UPLOAD_ERR_PARTIAL => 'El archivo se subió parcialmente',
            UPLOAD_ERR_NO_FILE => 'No se seleccionó archivo',
            UPLOAD_ERR_NO_TMP_DIR => 'Directorio temporal no disponible',
            UPLOAD_ERR_CANT_WRITE => 'Error al escribir el archivo',
            UPLOAD_ERR_EXTENSION => 'Subida detenida por extensión'
        ];

        return $messages[$error] ?? 'Error desconocido en la subida';
    }
}
```

## 📊 Auditoría y Logging

### 1. Sistema de Auditoría

#### Logger de Seguridad
```php
<?php
class SecurityLogger
{
    private string $logFile;

    public function __construct(string $logFile = 'security.log')
    {
        $this->logFile = __DIR__ . "/../storage/logs/{$logFile}";
    }

    public function logLogin(string $username, bool $success, string $ip): void
    {
        $this->log('LOGIN', [
            'username' => $username,
            'success' => $success,
            'ip' => $ip,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
        ]);
    }

    public function logAccessDenied(string $resource, string $ip): void
    {
        $this->log('ACCESS_DENIED', [
            'resource' => $resource,
            'ip' => $ip,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
        ]);
    }

    public function logSuspiciousActivity(string $activity, array $context = []): void
    {
        $this->log('SUSPICIOUS_ACTIVITY', array_merge($context, [
            'activity' => $activity,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'Unknown'
        ]));
    }

    private function log(string $event, array $data): void
    {
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'event' => $event,
            'data' => $data
        ];

        $logLine = json_encode($logEntry) . PHP_EOL;
        file_put_contents($this->logFile, $logLine, FILE_APPEND | LOCK_EX);
    }
}
```

### 2. Detección de Intrusiones

#### Sistema de Detección
```php
<?php
class IntrusionDetection
{
    private SecurityLogger $logger;
    private array $suspiciousPatterns = [
        '/union.*select/i',
        '/script.*alert/i',
        '/<script/i',
        '/javascript:/i',
        '/\.\.\//i', // Directory traversal
        '/eval\(/i',
        '/exec\(/i'
    ];

    public function __construct()
    {
        $this->logger = new SecurityLogger();
    }

    public function checkInput(string $input): bool
    {
        foreach ($this->suspiciousPatterns as $pattern) {
            if (preg_match($pattern, $input)) {
                $this->logger->logSuspiciousActivity('Suspicious input detected', [
                    'input' => substr($input, 0, 100),
                    'pattern' => $pattern
                ]);
                return false;
            }
        }
        return true;
    }

    public function checkBruteForce(string $identifier): bool
    {
        $key = "brute_force:{$identifier}";
        $redis = $this->getRedis();
        $attempts = $redis->get($key) ?: 0;

        if ($attempts >= 5) {
            $this->logger->logSuspiciousActivity('Brute force attempt detected', [
                'identifier' => $identifier
            ]);
            return false;
        }

        $redis->incr($key);
        $redis->expire($key, 900); // 15 minutos
        return true;
    }
}
```

## 🔧 Configuración de Seguridad

### 1. Configuración PHP Segura

#### php.ini Recomendado
```ini
; Configuración de seguridad PHP
expose_php = Off
display_errors = Off
log_errors = On
error_log = /path/to/error.log

; Límites de recursos
max_execution_time = 30
max_input_time = 60
memory_limit = 128M
post_max_size = 8M
upload_max_filesize = 5M

; Configuración de sesiones
session.cookie_httponly = 1
session.cookie_secure = 1
session.use_strict_mode = 1
session.cookie_samesite = Strict

; Configuración de archivos
file_uploads = On
upload_tmp_dir = /tmp/uploads
```

### 2. Configuración de Servidor Web

#### Apache (.htaccess)
```apache
# Configuración de seguridad Apache
ServerTokens Prod
ServerSignature Off

# Headers de seguridad
Header always set X-Content-Type-Options nosniff
Header always set X-Frame-Options DENY
Header always set X-XSS-Protection "1; mode=block"
Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains"

# Ocultar información del servidor
Header unset Server
Header unset X-Powered-By

# Prevenir acceso a archivos sensibles
<Files ".env">
    Order allow,deny
    Deny from all
</Files>

<Files "*.log">
    Order allow,deny
    Deny from all
</Files>
```

#### Nginx
```nginx
# Configuración de seguridad Nginx
server_tokens off;

# Headers de seguridad
add_header X-Content-Type-Options nosniff;
add_header X-Frame-Options DENY;
add_header X-XSS-Protection "1; mode=block";
add_header Strict-Transport-Security "max-age=31536000; includeSubDomains";

# Ocultar información del servidor
more_clear_headers Server;
more_clear_headers X-Powered-By;

# Prevenir acceso a archivos sensibles
location ~ /\.env$ {
    deny all;
}

location ~ \.log$ {
    deny all;
}
```

## 🚨 Respuesta a Incidentes

### 1. Plan de Respuesta

#### Procedimientos de Emergencia
```php
<?php
class IncidentResponse
{
    public function handleSecurityIncident(string $type, array $details): void
    {
        // Log del incidente
        $this->logIncident($type, $details);
        
        // Notificar administradores
        $this->notifyAdmins($type, $details);
        
        // Tomar medidas automáticas
        $this->takeAutomaticActions($type, $details);
    }

    private function logIncident(string $type, array $details): void
    {
        $logger = new SecurityLogger();
        $logger->logSuspiciousActivity("Security incident: {$type}", $details);
    }

    private function notifyAdmins(string $type, array $details): void
    {
        // Enviar email a administradores
        $subject = "Security Incident: {$type}";
        $message = "Incident details: " . json_encode($details);
        
        // Implementar envío de email
    }

    private function takeAutomaticActions(string $type, array $details): void
    {
        switch ($type) {
            case 'brute_force':
                $this->blockIP($details['ip']);
                break;
            case 'sql_injection':
                $this->blockIP($details['ip']);
                break;
            case 'xss_attempt':
                $this->blockIP($details['ip']);
                break;
        }
    }

    private function blockIP(string $ip): void
    {
        // Implementar bloqueo de IP
        error_log("Blocking IP: {$ip}");
    }
}
```

## 📋 Checklist de Seguridad

### ✅ Configuración Inicial
- [ ] Configuración PHP segura
- [ ] Headers de seguridad configurados
- [ ] HTTPS habilitado
- [ ] Archivos sensibles protegidos
- [ ] Base de datos con usuario limitado

### ✅ Autenticación
- [ ] Contraseñas hasheadas con algoritmo seguro
- [ ] Sesiones seguras configuradas
- [ ] Timeout de sesión implementado
- [ ] Regeneración de ID de sesión
- [ ] Logout seguro implementado

### ✅ Autorización
- [ ] Control de acceso basado en roles
- [ ] Middleware de autorización
- [ ] Validación de permisos en cada endpoint
- [ ] Principio de menor privilegio aplicado

### ✅ Validación de Datos
- [ ] Validación en frontend y backend
- [ ] Sanitización de entrada
- [ ] Prepared statements para SQL
- [ ] Validación de archivos
- [ ] Límites de tamaño implementados

### ✅ Protección contra Ataques
- [ ] Protección CSRF implementada
- [ ] Rate limiting configurado
- [ ] Headers de seguridad
- [ ] Content Security Policy
- [ ] Validación de entrada robusta

### ✅ Auditoría y Monitoreo
- [ ] Logs de seguridad implementados
- [ ] Detección de intrusiones
- [ ] Monitoreo de actividad sospechosa
- [ ] Plan de respuesta a incidentes
- [ ] Backup de logs

### ✅ Mantenimiento
- [ ] Actualizaciones de seguridad regulares
- [ ] Revisión periódica de logs
- [ ] Auditoría de permisos
- [ ] Pruebas de penetración
- [ ] Documentación de seguridad actualizada

---

**Recuerda**: La seguridad es un proceso continuo, no un estado final. Mantén siempre actualizadas las medidas de seguridad y monitorea constantemente la aplicación.
