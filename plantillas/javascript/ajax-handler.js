/**
 * AJAX Handler - Manejador de Peticiones AJAX
 * Proporciona funciones comunes para manejar peticiones AJAX
 * 
 * @author Tu Nombre
 * @version 1.0
 * @date 2025
 */

class AjaxHandler {
    constructor() {
        this.defaultOptions = {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        };
        
        this.setupCSRF();
        this.setupGlobalHandlers();
    }

    /**
     * Configurar token CSRF
     */
    setupCSRF() {
        const csrfToken = document.querySelector('meta[name="csrf-token"]');
        if (csrfToken) {
            this.defaultOptions.headers['X-CSRF-Token'] = csrfToken.getAttribute('content');
        }
    }

    /**
     * Configurar manejadores globales
     */
    setupGlobalHandlers() {
        // Interceptar enlaces con data-ajax
        document.addEventListener('click', (e) => {
            const link = e.target.closest('[data-ajax]');
            if (link) {
                e.preventDefault();
                this.handleAjaxLink(link);
            }
        });

        // Interceptar formularios con data-ajax
        document.addEventListener('submit', (e) => {
            const form = e.target.closest('form[data-ajax]');
            if (form) {
                e.preventDefault();
                this.handleAjaxForm(form);
            }
        });
    }

    /**
     * Manejar enlaces AJAX
     */
    handleAjaxLink(link) {
        const url = link.href || link.dataset.url;
        const method = link.dataset.method || 'GET';
        const confirm = link.dataset.confirm;
        const callback = link.dataset.callback;

        if (confirm && !window.confirm(confirm)) {
            return;
        }

        this.request(url, { method })
            .then(response => {
                if (callback && window[callback]) {
                    window[callback](response);
                } else {
                    this.handleResponse(response);
                }
            })
            .catch(error => {
                this.handleError(error);
            });
    }

    /**
     * Manejar formularios AJAX
     */
    handleAjaxForm(form) {
        const url = form.action || form.dataset.url;
        const method = form.method || 'POST';
        const formData = new FormData(form);

        this.request(url, {
            method,
            body: formData,
            headers: {} // No establecer Content-Type para FormData
        })
        .then(response => {
            this.handleResponse(response);
        })
        .catch(error => {
            this.handleError(error);
        });
    }

    /**
     * Realizar petición AJAX
     */
    async request(url, options = {}) {
        const config = {
            ...this.defaultOptions,
            ...options
        };

        // Agregar parámetros a URL para GET
        if (config.method === 'GET' && config.params) {
            const urlObj = new URL(url, window.location.origin);
            Object.keys(config.params).forEach(key => {
                urlObj.searchParams.append(key, config.params[key]);
            });
            url = urlObj.toString();
        }

        try {
            const response = await fetch(url, config);
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const contentType = response.headers.get('content-type');
            if (contentType && contentType.includes('application/json')) {
                return await response.json();
            } else {
                return await response.text();
            }
        } catch (error) {
            console.error('AJAX Error:', error);
            throw error;
        }
    }

    /**
     * Manejar respuesta AJAX
     */
    handleResponse(response) {
        if (typeof response === 'string') {
            // Respuesta HTML - actualizar contenido
            this.updateContent(response);
            return;
        }

        if (response.success === false) {
            this.showError(response.message || 'Error en la operación');
            return;
        }

        // Manejar diferentes tipos de respuesta
        if (response.redirect) {
            window.location.href = response.url;
        } else if (response.update_view) {
            this.updateView(response.target, response.content, response.method);
        } else if (response.modal) {
            this.handleModal(response);
        } else if (response.notification) {
            this.showNotification(response.message, response.type, response.duration);
        } else if (response.form_response) {
            this.handleFormResponse(response);
        } else {
            // Respuesta exitosa genérica
            this.showSuccess(response.message || 'Operación exitosa');
        }
    }

    /**
     * Manejar error AJAX
     */
    handleError(error) {
        console.error('AJAX Error:', error);
        this.showError('Error de conexión. Inténtalo de nuevo.');
    }

    /**
     * Actualizar contenido de la página
     */
    updateContent(html) {
        const container = document.querySelector('[data-content]') || document.body;
        container.innerHTML = html;
    }

    /**
     * Actualizar vista específica
     */
    updateView(target, content, method = 'html') {
        const element = document.querySelector(target);
        if (!element) return;

        switch (method) {
            case 'html':
                element.innerHTML = content;
                break;
            case 'append':
                element.insertAdjacentHTML('beforeend', content);
                break;
            case 'prepend':
                element.insertAdjacentHTML('afterbegin', content);
                break;
            case 'replace':
                element.outerHTML = content;
                break;
        }
    }

    /**
     * Manejar modal
     */
    handleModal(response) {
        const modalId = response.modal_id;
        const action = response.action;
        const data = response.data;

        if (action === 'show') {
            if (window.showModal) {
                window.showModal(data);
            } else {
                const modal = new bootstrap.Modal(document.getElementById(modalId));
                modal.show();
            }
        } else if (action === 'hide') {
            const modal = bootstrap.Modal.getInstance(document.getElementById(modalId));
            if (modal) {
                modal.hide();
            }
        }
    }

    /**
     * Manejar respuesta de formulario
     */
    handleFormResponse(response) {
        if (response.success) {
            this.showSuccess(response.message);
            // Cerrar modal si existe
            const modal = document.querySelector('.modal.show');
            if (modal) {
                const bsModal = bootstrap.Modal.getInstance(modal);
                if (bsModal) {
                    bsModal.hide();
                }
            }
        } else {
            this.showFormErrors(response.errors);
        }
    }

    /**
     * Mostrar errores de formulario
     */
    showFormErrors(errors) {
        // Limpiar errores previos
        document.querySelectorAll('.is-invalid').forEach(field => {
            field.classList.remove('is-invalid');
        });

        const errorContainer = document.querySelector('#formErrors') || 
                              document.querySelector('.alert-danger');
        
        if (errorContainer) {
            errorContainer.classList.remove('d-none');
            const errorList = errorContainer.querySelector('ul') || errorContainer;
            
            if (Array.isArray(errors)) {
                errorList.innerHTML = errors.map(error => `<li>${error}</li>`).join('');
            } else if (typeof errors === 'object') {
                errorList.innerHTML = Object.keys(errors)
                    .map(field => `<li>${field}: ${errors[field]}</li>`)
                    .join('');
            }
        }

        // Marcar campos con error
        if (typeof errors === 'object') {
            Object.keys(errors).forEach(field => {
                const fieldElement = document.querySelector(`[name="${field}"]`);
                if (fieldElement) {
                    fieldElement.classList.add('is-invalid');
                }
            });
        }
    }

    /**
     * Mostrar notificación
     */
    showNotification(message, type = 'info', duration = 5000) {
        // Crear elemento de notificación
        const notification = document.createElement('div');
        notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
        notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
        
        notification.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;

        document.body.appendChild(notification);

        // Auto-remover después de la duración especificada
        if (duration > 0) {
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, duration);
        }
    }

    /**
     * Mostrar mensaje de éxito
     */
    showSuccess(message) {
        this.showNotification(message, 'success');
    }

    /**
     * Mostrar mensaje de error
     */
    showError(message) {
        this.showNotification(message, 'danger');
    }

    /**
     * Mostrar mensaje de advertencia
     */
    showWarning(message) {
        this.showNotification(message, 'warning');
    }

    /**
     * Mostrar mensaje de información
     */
    showInfo(message) {
        this.showNotification(message, 'info');
    }
}

// Inicializar manejador AJAX global
const ajaxHandler = new AjaxHandler();

// Funciones globales de conveniencia
window.ajaxRequest = (url, options) => ajaxHandler.request(url, options);
window.showNotification = (message, type, duration) => ajaxHandler.showNotification(message, type, duration);
window.showSuccess = (message) => ajaxHandler.showSuccess(message);
window.showError = (message) => ajaxHandler.showError(message);
window.showWarning = (message) => ajaxHandler.showWarning(message);
window.showInfo = (message) => ajaxHandler.showInfo(message);
