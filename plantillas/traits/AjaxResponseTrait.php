<?php
/**
 * AjaxResponseTrait - Trait para Respuestas AJAX
 * Proporciona métodos comunes para manejar respuestas AJAX
 * 
 * @author Tu Nombre
 * @version 1.0
 * @date 2025
 */

namespace App\Traits;

trait AjaxResponseTrait
{
    /**
     * Respuesta AJAX exitosa
     * 
     * @param mixed $data Datos a devolver
     * @param string $message Mensaje de éxito
     * @param int $status Código de estado HTTP
     */
    protected function jsonSuccess($data = null, string $message = 'Operación exitosa', int $status = 200): void
    {
        $response = [
            'success' => true,
            'message' => $message,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        $this->json($response, $status);
    }

    /**
     * Respuesta AJAX de error
     * 
     * @param string $message Mensaje de error
     * @param int $status Código de estado HTTP
     * @param array $errors Errores específicos (opcional)
     */
    protected function jsonError(string $message = 'Error en la operación', int $status = 400, array $errors = []): void
    {
        $response = [
            'success' => false,
            'message' => $message,
            'errors' => $errors,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        $this->json($response, $status);
    }

    /**
     * Respuesta AJAX de validación
     * 
     * @param array $errors Errores de validación
     * @param string $message Mensaje general
     */
    protected function jsonValidationError(array $errors, string $message = 'Errores de validación'): void
    {
        $this->jsonError($message, 422, $errors);
    }

    /**
     * Respuesta AJAX de datos paginados
     * 
     * @param array $data Datos de la página actual
     * @param int $total Total de registros
     * @param int $page Página actual
     * @param int $perPage Registros por página
     * @param string $message Mensaje de éxito
     */
    protected function jsonPaginated(array $data, int $total, int $page, int $perPage, string $message = 'Datos obtenidos exitosamente'): void
    {
        $totalPages = ceil($total / $perPage);
        
        $response = [
            'success' => true,
            'message' => $message,
            'data' => $data,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $totalPages,
                'has_next' => $page < $totalPages,
                'has_prev' => $page > 1
            ],
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        $this->json($response);
    }

    /**
     * Respuesta AJAX de confirmación
     * 
     * @param string $message Mensaje de confirmación
     * @param array $data Datos adicionales
     */
    protected function jsonConfirm(string $message, array $data = []): void
    {
        $response = [
            'success' => true,
            'confirm' => true,
            'message' => $message,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        $this->json($response);
    }

    /**
     * Respuesta AJAX de redirección
     * 
     * @param string $url URL de destino
     * @param string $message Mensaje a mostrar
     * @param string $type Tipo de mensaje
     */
    protected function jsonRedirect(string $url, string $message = '', string $type = 'success'): void
    {
        $response = [
            'success' => true,
            'redirect' => true,
            'url' => baseUrl($url),
            'message' => $message,
            'type' => $type,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        $this->json($response);
    }

    /**
     * Respuesta AJAX de actualización de vista
     * 
     * @param string $target Selector del elemento a actualizar
     * @param string $content Contenido HTML
     * @param string $method Método de actualización (html, append, prepend)
     */
    protected function jsonUpdateView(string $target, string $content, string $method = 'html'): void
    {
        $response = [
            'success' => true,
            'update_view' => true,
            'target' => $target,
            'content' => $content,
            'method' => $method,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        $this->json($response);
    }

    /**
     * Respuesta AJAX de modal
     * 
     * @param string $modalId ID del modal
     * @param string $action Acción (show, hide, update)
     * @param array $data Datos para el modal
     */
    protected function jsonModal(string $modalId, string $action = 'show', array $data = []): void
    {
        $response = [
            'success' => true,
            'modal' => true,
            'modal_id' => $modalId,
            'action' => $action,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        $this->json($response);
    }

    /**
     * Respuesta AJAX de notificación
     * 
     * @param string $message Mensaje de la notificación
     * @param string $type Tipo de notificación (success, error, warning, info)
     * @param int $duration Duración en milisegundos (0 = permanente)
     */
    protected function jsonNotification(string $message, string $type = 'info', int $duration = 5000): void
    {
        $response = [
            'success' => true,
            'notification' => true,
            'message' => $message,
            'type' => $type,
            'duration' => $duration,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        $this->json($response);
    }

    /**
     * Respuesta AJAX de formulario
     * 
     * @param bool $success Si el formulario se procesó correctamente
     * @param string $message Mensaje de resultado
     * @param array $errors Errores de validación
     * @param array $data Datos procesados
     */
    protected function jsonFormResponse(bool $success, string $message, array $errors = [], array $data = []): void
    {
        $response = [
            'success' => $success,
            'form_response' => true,
            'message' => $message,
            'errors' => $errors,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        $status = $success ? 200 : 422;
        $this->json($response, $status);
    }

    /**
     * Respuesta AJAX de carga
     * 
     * @param bool $loading Si está cargando
     * @param string $message Mensaje de carga
     */
    protected function jsonLoading(bool $loading = true, string $message = 'Cargando...'): void
    {
        $response = [
            'success' => true,
            'loading' => $loading,
            'message' => $message,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        $this->json($response);
    }

    /**
     * Respuesta AJAX de datos en tiempo real
     * 
     * @param mixed $data Datos actualizados
     * @param string $event Tipo de evento
     * @param array $metadata Metadatos adicionales
     */
    protected function jsonRealtime($data, string $event = 'update', array $metadata = []): void
    {
        $response = [
            'success' => true,
            'realtime' => true,
            'event' => $event,
            'data' => $data,
            'metadata' => $metadata,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        $this->json($response);
    }

    /**
     * Verificar si la respuesta debe ser AJAX
     * 
     * @return bool True si debe ser AJAX
     */
    protected function shouldReturnAjax(): bool
    {
        return $this->isAjax() || 
               (isset($_GET['ajax']) && $_GET['ajax'] === '1') ||
               (isset($_POST['ajax']) && $_POST['ajax'] === '1');
    }

    /**
     * Manejar respuesta automática (AJAX o web)
     * 
     * @param mixed $data Datos a devolver
     * @param string $successMessage Mensaje de éxito
     * @param string $redirectUrl URL de redirección (solo para web)
     */
    protected function handleResponse($data = null, string $successMessage = 'Operación exitosa', string $redirectUrl = ''): void
    {
        if ($this->shouldReturnAjax()) {
            $this->jsonSuccess($data, $successMessage);
        } else {
            if (!empty($redirectUrl)) {
                $this->redirect($redirectUrl, $successMessage);
            } else {
                $this->jsonSuccess($data, $successMessage);
            }
        }
    }
}
