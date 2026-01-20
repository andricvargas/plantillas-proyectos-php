<?php
/**
 * BaseController - Controlador Base
 * Proporciona funcionalidades comunes para todos los controladores
 * 
 * @author Tu Nombre
 * @version 1.0
 * @date 2025
 */

namespace App\Controllers;

use App\Traits\AjaxResponseTrait;

abstract class BaseController
{
    use AjaxResponseTrait;

    /**
     * Renderizar vista con datos
     * 
     * @param string $view Ruta de la vista (sin .php)
     * @param array $data Datos para pasar a la vista
     * @throws \Exception Si la vista no existe
     */
    protected function render(string $view, array $data = []): void
    {
        // Extraer variables para la vista
        extract($data);
        
        // Construir ruta completa de la vista
        $viewPath = __DIR__ . "/../../resources/views/{$view}.php";
        
        if (!file_exists($viewPath)) {
            throw new \Exception("Vista no encontrada: {$view}");
        }
        
        // Incluir la vista
        include $viewPath;
    }

    /**
     * Redirigir a otra URL
     * 
     * @param string $url URL de destino
     * @param string $message Mensaje a mostrar (opcional)
     * @param string $type Tipo de mensaje (success, error, warning, info)
     */
    protected function redirect(string $url, string $message = '', string $type = 'success'): void
    {
        // Agregar mensaje a la sesión si se proporciona
        if (!empty($message)) {
            $_SESSION['flash_message'] = $message;
            $_SESSION['flash_type'] = $type;
        }
        
        // Construir URL completa
        $fullUrl = baseUrl($url);
        
        // Redirigir
        header("Location: {$fullUrl}");
        exit;
    }

    /**
     * Devolver respuesta JSON
     * 
     * @param array $data Datos a devolver
     * @param int $status Código de estado HTTP
     */
    protected function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Validar datos POST
     * 
     * @param array $required Campos requeridos
     * @return array Datos validados
     * @throws \Exception Si el método no es POST o faltan campos
     */
    protected function validatePost(array $required = []): array
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            throw new \Exception('Método no permitido. Se requiere POST.');
        }

        $data = [];
        $errors = [];

        // Validar campos requeridos
        foreach ($required as $field) {
            if (!isset($_POST[$field]) || empty(trim($_POST[$field]))) {
                $errors[] = "El campo '{$field}' es requerido";
            } else {
                $data[$field] = trim($_POST[$field]);
            }
        }

        if (!empty($errors)) {
            throw new \Exception(implode(', ', $errors));
        }

        return $data;
    }

    /**
     * Validar datos GET
     * 
     * @param array $required Campos requeridos
     * @return array Datos validados
     * @throws \Exception Si faltan campos
     */
    protected function validateGet(array $required = []): array
    {
        $data = [];
        $errors = [];

        // Validar campos requeridos
        foreach ($required as $field) {
            if (!isset($_GET[$field]) || empty(trim($_GET[$field]))) {
                $errors[] = "El parámetro '{$field}' es requerido";
            } else {
                $data[$field] = trim($_GET[$field]);
            }
        }

        if (!empty($errors)) {
            throw new \Exception(implode(', ', $errors));
        }

        return $data;
    }

    /**
     * Sanitizar datos de entrada
     * 
     * @param array $data Datos a sanitizar
     * @return array Datos sanitizados
     */
    protected function sanitize(array $data): array
    {
        $sanitized = [];
        
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                // Sanitizar string
                $sanitized[$key] = trim(htmlspecialchars($value, ENT_QUOTES, 'UTF-8'));
            } elseif (is_array($value)) {
                // Sanitizar array recursivamente
                $sanitized[$key] = $this->sanitize($value);
            } else {
                // Mantener otros tipos
                $sanitized[$key] = $value;
            }
        }
        
        return $sanitized;
    }

    /**
     * Verificar si la petición es AJAX
     * 
     * @return bool True si es AJAX
     */
    protected function isAjax(): bool
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    /**
     * Obtener datos JSON de la petición
     * 
     * @return array Datos JSON decodificados
     * @throws \Exception Si no se puede decodificar
     */
    protected function getJsonData(): array
    {
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception('Datos JSON inválidos: ' . json_last_error_msg());
        }
        
        return $data ?? [];
    }

    /**
     * Manejar excepción y devolver respuesta apropiada
     * 
     * @param \Exception $e Excepción capturada
     * @param string $defaultMessage Mensaje por defecto
     */
    protected function handleException(\Exception $e, string $defaultMessage = 'Error interno del servidor'): void
    {
        // Log del error
        error_log("Error en " . get_class($this) . ": " . $e->getMessage());
        
        if ($this->isAjax()) {
            // Respuesta AJAX
            $this->jsonError($e->getMessage() ?: $defaultMessage);
        } else {
            // Respuesta web
            $this->render('errors/500', [
                'mensaje' => $e->getMessage() ?: $defaultMessage,
                'titulo' => 'Error del Servidor'
            ]);
        }
    }

    /**
     * Verificar autenticación
     * 
     * @throws \Exception Si no está autenticado
     */
    protected function requireAuth(): void
    {
        if (!isset($_SESSION['usuario_id'])) {
            if ($this->isAjax()) {
                $this->jsonError('No autorizado', 401);
            } else {
                $this->redirect('/login', 'Debes iniciar sesión para acceder a esta página', 'warning');
            }
        }
    }

    /**
     * Verificar permisos de usuario
     * 
     * @param string $permission Permiso requerido
     * @throws \Exception Si no tiene permisos
     */
    protected function requirePermission(string $permission): void
    {
        $this->requireAuth();
        
        $userRole = $_SESSION['usuario_rol'] ?? 'usuario';
        
        // Lógica de verificación de permisos
        $allowedRoles = $this->getRolesForPermission($permission);
        
        if (!in_array($userRole, $allowedRoles)) {
            if ($this->isAjax()) {
                $this->jsonError('No tienes permisos para realizar esta acción', 403);
            } else {
                $this->redirect('/dashboard', 'No tienes permisos para acceder a esta página', 'error');
            }
        }
    }

    /**
     * Obtener roles permitidos para un permiso
     * 
     * @param string $permission Permiso
     * @return array Roles permitidos
     */
    private function getRolesForPermission(string $permission): array
    {
        $permissions = [
            'admin' => ['admin'],
            'usuarios.create' => ['admin'],
            'usuarios.edit' => ['admin', 'moderador'],
            'usuarios.delete' => ['admin'],
            'usuarios.view' => ['admin', 'moderador', 'usuario'],
            'dashboard' => ['admin', 'moderador', 'usuario']
        ];
        
        return $permissions[$permission] ?? [];
    }

    /**
     * Obtener mensaje flash de la sesión
     * 
     * @return array|null Mensaje y tipo, o null si no hay
     */
    protected function getFlashMessage(): ?array
    {
        if (isset($_SESSION['flash_message'])) {
            $message = $_SESSION['flash_message'];
            $type = $_SESSION['flash_type'] ?? 'info';
            
            // Limpiar mensaje de la sesión
            unset($_SESSION['flash_message'], $_SESSION['flash_type']);
            
            return ['message' => $message, 'type' => $type];
        }
        
        return null;
    }

    /**
     * Establecer mensaje flash en la sesión
     * 
     * @param string $message Mensaje
     * @param string $type Tipo de mensaje
     */
    protected function setFlashMessage(string $message, string $type = 'info'): void
    {
        $_SESSION['flash_message'] = $message;
        $_SESSION['flash_type'] = $type;
    }
}
