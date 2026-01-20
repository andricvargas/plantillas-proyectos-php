<?php
/**
 * BaseService - Servicio Base
 * Proporciona funcionalidades comunes para todos los servicios
 * 
 * @author Tu Nombre
 * @version 1.0
 * @date 2025
 */

namespace App\Services;

abstract class BaseService
{
    /**
     * Validar datos requeridos
     * 
     * @param array $data Datos a validar
     * @param array $required Campos requeridos
     * @throws \Exception Si faltan campos requeridos
     */
    protected function validateRequired(array $data, array $required): void
    {
        $errors = [];
        
        foreach ($required as $field) {
            if (!isset($data[$field]) || empty(trim($data[$field]))) {
                $errors[] = "El campo '{$field}' es requerido";
            }
        }
        
        if (!empty($errors)) {
            throw new \Exception(implode(', ', $errors));
        }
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
                $sanitized[$key] = trim(htmlspecialchars($value, ENT_QUOTES, 'UTF-8'));
            } elseif (is_array($value)) {
                $sanitized[$key] = $this->sanitize($value);
            } else {
                $sanitized[$key] = $value;
            }
        }
        
        return $sanitized;
    }

    /**
     * Validar email
     * 
     * @param string $email Email a validar
     * @throws \Exception Si el email no es válido
     */
    protected function validateEmail(string $email): void
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \Exception('El email no es válido');
        }
    }

    /**
     * Validar contraseña
     * 
     * @param string $password Contraseña a validar
     * @param int $minLength Longitud mínima
     * @throws \Exception Si la contraseña no cumple los requisitos
     */
    protected function validatePassword(string $password, int $minLength = 8): void
    {
        if (strlen($password) < $minLength) {
            throw new \Exception("La contraseña debe tener al menos {$minLength} caracteres");
        }
        
        if (!preg_match('/[A-Z]/', $password)) {
            throw new \Exception('La contraseña debe contener al menos una mayúscula');
        }
        
        if (!preg_match('/[0-9]/', $password)) {
            throw new \Exception('La contraseña debe contener al menos un número');
        }
    }

    /**
     * Validar número
     * 
     * @param mixed $value Valor a validar
     * @param int|null $min Valor mínimo
     * @param int|null $max Valor máximo
     * @throws \Exception Si el número no es válido
     */
    protected function validateNumber($value, ?int $min = null, ?int $max = null): void
    {
        if (!is_numeric($value)) {
            throw new \Exception('El valor debe ser un número');
        }
        
        $num = (float)$value;
        
        if ($min !== null && $num < $min) {
            throw new \Exception("El valor debe ser mayor o igual a {$min}");
        }
        
        if ($max !== null && $num > $max) {
            throw new \Exception("El valor debe ser menor o igual a {$max}");
        }
    }

    /**
     * Validar fecha
     * 
     * @param string $date Fecha a validar
     * @param string $format Formato de fecha
     * @throws \Exception Si la fecha no es válida
     */
    protected function validateDate(string $date, string $format = 'Y-m-d'): void
    {
        $d = \DateTime::createFromFormat($format, $date);
        if (!$d || $d->format($format) !== $date) {
            throw new \Exception("La fecha debe tener el formato {$format}");
        }
    }

    /**
     * Validar URL
     * 
     * @param string $url URL a validar
     * @throws \Exception Si la URL no es válida
     */
    protected function validateUrl(string $url): void
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            throw new \Exception('La URL no es válida');
        }
    }

    /**
     * Generar hash seguro
     * 
     * @param string $data Datos a hashear
     * @return string Hash generado
     */
    protected function generateHash(string $data): string
    {
        return hash('sha256', $data . $_ENV['APP_KEY'] ?? 'default_key');
    }

    /**
     * Generar token aleatorio
     * 
     * @param int $length Longitud del token
     * @return string Token generado
     */
    protected function generateToken(int $length = 32): string
    {
        return bin2hex(random_bytes($length));
    }

    /**
     * Formatear fecha para base de datos
     * 
     * @param string $date Fecha a formatear
     * @param string $format Formato de entrada
     * @return string Fecha formateada
     */
    protected function formatDateForDb(string $date, string $format = 'Y-m-d'): string
    {
        $d = \DateTime::createFromFormat($format, $date);
        return $d ? $d->format('Y-m-d H:i:s') : date('Y-m-d H:i:s');
    }

    /**
     * Formatear fecha para mostrar
     * 
     * @param string $date Fecha de la base de datos
     * @param string $format Formato de salida
     * @return string Fecha formateada
     */
    protected function formatDateForDisplay(string $date, string $format = 'd/m/Y'): string
    {
        $d = new \DateTime($date);
        return $d->format($format);
    }

    /**
     * Log de actividad
     * 
     * @param string $action Acción realizada
     * @param array $context Contexto adicional
     */
    protected function logActivity(string $action, array $context = []): void
    {
        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'action' => $action,
            'user_id' => $_SESSION['usuario_id'] ?? null,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
            'context' => $context
        ];
        
        error_log('Activity: ' . json_encode($logData));
    }

    /**
     * Manejar excepción y log
     * 
     * @param \Exception $e Excepción capturada
     * @param string $context Contexto del error
     * @throws \Exception Re-lanzar excepción
     */
    protected function handleException(\Exception $e, string $context = ''): void
    {
        $this->logActivity('error', [
            'message' => $e->getMessage(),
            'context' => $context,
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]);
        
        throw $e;
    }

    /**
     * Verificar permisos
     * 
     * @param string $permission Permiso requerido
     * @param int|null $userId ID del usuario (opcional)
     * @throws \Exception Si no tiene permisos
     */
    protected function checkPermission(string $permission, ?int $userId = null): void
    {
        $userId = $userId ?? $_SESSION['usuario_id'] ?? null;
        
        if (!$userId) {
            throw new \Exception('Usuario no autenticado');
        }
        
        $userRole = $_SESSION['usuario_rol'] ?? 'usuario';
        
        // Lógica de verificación de permisos
        $allowedRoles = $this->getRolesForPermission($permission);
        
        if (!in_array($userRole, $allowedRoles)) {
            throw new \Exception('No tienes permisos para realizar esta acción');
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
     * Paginar resultados
     * 
     * @param array $data Datos a paginar
     * @param int $page Página actual
     * @param int $perPage Registros por página
     * @return array Datos paginados
     */
    protected function paginate(array $data, int $page = 1, int $perPage = 10): array
    {
        $total = count($data);
        $offset = ($page - 1) * $perPage;
        $paginatedData = array_slice($data, $offset, $perPage);
        
        return [
            'data' => $paginatedData,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => ceil($total / $perPage),
                'has_next' => $page < ceil($total / $perPage),
                'has_prev' => $page > 1
            ]
        ];
    }

    /**
     * Buscar en array
     * 
     * @param array $data Datos donde buscar
     * @param string $field Campo a buscar
     * @param mixed $value Valor a buscar
     * @return array|null Elemento encontrado o null
     */
    protected function searchInArray(array $data, string $field, $value): ?array
    {
        foreach ($data as $item) {
            if (isset($item[$field]) && $item[$field] === $value) {
                return $item;
            }
        }
        
        return null;
    }

    /**
     * Ordenar array
     * 
     * @param array $data Datos a ordenar
     * @param string $field Campo por el cual ordenar
     * @param string $direction Dirección (asc/desc)
     * @return array Datos ordenados
     */
    protected function sortArray(array $data, string $field, string $direction = 'asc'): array
    {
        usort($data, function($a, $b) use ($field, $direction) {
            $aVal = $a[$field] ?? '';
            $bVal = $b[$field] ?? '';
            
            if ($direction === 'desc') {
                return $bVal <=> $aVal;
            }
            
            return $aVal <=> $bVal;
        });
        
        return $data;
    }

    /**
     * Filtrar array
     * 
     * @param array $data Datos a filtrar
     * @param array $filters Filtros a aplicar
     * @return array Datos filtrados
     */
    protected function filterArray(array $data, array $filters): array
    {
        return array_filter($data, function($item) use ($filters) {
            foreach ($filters as $field => $value) {
                if (!isset($item[$field]) || $item[$field] !== $value) {
                    return false;
                }
            }
            return true;
        });
    }
}
