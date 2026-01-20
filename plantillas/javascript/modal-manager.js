/**
 * Modal Manager - Gestor de Modales
 * Proporciona funciones para manejar modales de forma consistente
 * 
 * @author Tu Nombre
 * @version 1.0
 * @date 2025
 */

class ModalManager {
    constructor() {
        this.activeModals = new Map();
        this.setupGlobalHandlers();
    }

    /**
     * Configurar manejadores globales
     */
    setupGlobalHandlers() {
        // Interceptar enlaces que abren modales
        document.addEventListener('click', (e) => {
            const link = e.target.closest('[data-modal]');
            if (link) {
                e.preventDefault();
                this.openModalFromLink(link);
            }
        });

        // Interceptar botones que abren modales
        document.addEventListener('click', (e) => {
            const button = e.target.closest('[data-bs-toggle="modal"]');
            if (button) {
                const target = button.getAttribute('data-bs-target');
                if (target) {
                    this.openModal(target);
                }
            }
        });
    }

    /**
     * Abrir modal desde enlace
     */
    openModalFromLink(link) {
        const modalId = link.dataset.modal;
        const modalType = link.dataset.modalType || 'base';
        const data = this.parseDataAttributes(link.dataset);

        this.openModal(modalId, modalType, data);
    }

    /**
     * Abrir modal
     */
    openModal(modalId, type = 'base', data = {}) {
        const modalElement = document.getElementById(modalId);
        if (!modalElement) {
            console.error(`Modal con ID '${modalId}' no encontrado`);
            return;
        }

        const modal = new bootstrap.Modal(modalElement);
        
        // Configurar modal según el tipo
        this.configureModal(modalElement, type, data);
        
        // Mostrar modal
        modal.show();
        
        // Guardar referencia
        this.activeModals.set(modalId, modal);
    }

    /**
     * Cerrar modal
     */
    closeModal(modalId) {
        const modal = this.activeModals.get(modalId);
        if (modal) {
            modal.hide();
            this.activeModals.delete(modalId);
        }
    }

    /**
     * Cerrar todos los modales
     */
    closeAllModals() {
        this.activeModals.forEach((modal, modalId) => {
            modal.hide();
        });
        this.activeModals.clear();
    }

    /**
     * Configurar modal según el tipo
     */
    configureModal(modalElement, type, data) {
        switch (type) {
            case 'confirm':
                this.configureConfirmModal(modalElement, data);
                break;
            case 'form':
                this.configureFormModal(modalElement, data);
                break;
            case 'info':
                this.configureInfoModal(modalElement, data);
                break;
            default:
                this.configureBaseModal(modalElement, data);
        }
    }

    /**
     * Configurar modal de confirmación
     */
    configureConfirmModal(modalElement, data) {
        const title = modalElement.querySelector('.modal-title');
        const message = modalElement.querySelector('#confirmMessage');
        const warning = modalElement.querySelector('#confirmWarning');
        const confirmBtn = modalElement.querySelector('#confirmButton');

        if (title && data.title) {
            title.innerHTML = `<i class="fas fa-exclamation-triangle text-warning me-2"></i>${data.title}`;
        }

        if (message && data.message) {
            message.textContent = data.message;
        }

        if (warning && data.warning) {
            warning.style.display = 'block';
            warning.querySelector('#warningText').textContent = data.warning;
        } else if (warning) {
            warning.style.display = 'none';
        }

        if (confirmBtn && data.confirmText) {
            confirmBtn.textContent = data.confirmText;
            confirmBtn.className = `btn ${data.confirmClass || 'btn-danger'}`;
        }

        // Configurar callback de confirmación
        if (data.onConfirm) {
            confirmBtn.onclick = () => {
                data.onConfirm();
                this.closeModal(modalElement.id);
            };
        }
    }

    /**
     * Configurar modal de formulario
     */
    configureFormModal(modalElement, data) {
        const title = modalElement.querySelector('.modal-title');
        const form = modalElement.querySelector('form');
        const submitBtn = modalElement.querySelector('#submitButton');
        const submitText = modalElement.querySelector('#submitText');

        if (title && data.title) {
            title.innerHTML = `<i class="fas fa-${data.icon || 'edit'} me-2"></i>${data.title}`;
        }

        if (form && data.action) {
            form.action = data.action;
        }

        if (submitText && data.submitText) {
            submitText.textContent = data.submitText;
        }

        // Llenar formulario con datos
        if (data.data && form) {
            this.fillFormData(form, data.data);
        }

        // Configurar callback de envío
        if (data.onSubmit) {
            form.onsubmit = (e) => {
                e.preventDefault();
                data.onSubmit(new FormData(form));
            };
        }
    }

    /**
     * Configurar modal de información
     */
    configureInfoModal(modalElement, data) {
        const title = modalElement.querySelector('.modal-title');
        const body = modalElement.querySelector('.modal-body');
        const footer = modalElement.querySelector('.modal-footer');

        if (title && data.title) {
            title.innerHTML = `<i class="fas fa-${data.icon || 'info-circle'} me-2"></i>${data.title}`;
        }

        if (body && data.content) {
            body.innerHTML = data.content;
        }

        if (footer && data.hideFooter) {
            footer.style.display = 'none';
        } else if (footer) {
            footer.style.display = 'block';
        }
    }

    /**
     * Configurar modal base
     */
    configureBaseModal(modalElement, data) {
        const title = modalElement.querySelector('.modal-title');
        const body = modalElement.querySelector('.modal-body');

        if (title && data.title) {
            title.textContent = data.title;
        }

        if (body && data.content) {
            body.innerHTML = data.content;
        }
    }

    /**
     * Llenar formulario con datos
     */
    fillFormData(form, data) {
        Object.keys(data).forEach(key => {
            const field = form.querySelector(`[name="${key}"]`);
            if (field) {
                if (field.type === 'checkbox' || field.type === 'radio') {
                    field.checked = data[key];
                } else {
                    field.value = data[key];
                }
            }
        });
    }

    /**
     * Parsear atributos de datos
     */
    parseDataAttributes(dataset) {
        const data = {};
        Object.keys(dataset).forEach(key => {
            if (key.startsWith('modal')) {
                const cleanKey = key.replace('modal', '').toLowerCase();
                data[cleanKey] = dataset[key];
            }
        });
        return data;
    }

    /**
     * Crear modal dinámicamente
     */
    createModal(options = {}) {
        const {
            id = 'dynamicModal',
            title = 'Modal',
            content = '',
            size = 'modal-lg',
            type = 'base'
        } = options;

        const modalHtml = `
            <div class="modal fade" id="${id}" tabindex="-1">
                <div class="modal-dialog ${size}">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">${title}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            ${content}
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        // Insertar modal en el DOM
        document.body.insertAdjacentHTML('beforeend', modalHtml);
        
        // Configurar y mostrar
        this.configureModal(document.getElementById(id), type, options);
        this.openModal(id);
    }

    /**
     * Mostrar modal de confirmación
     */
    showConfirm(options = {}) {
        const {
            title = 'Confirmar',
            message = '¿Estás seguro?',
            warning = null,
            confirmText = 'Confirmar',
            confirmClass = 'btn-danger',
            onConfirm = null
        } = options;

        this.createModal({
            id: 'confirmModal',
            title,
            content: `
                <div class="text-center">
                    <i class="fas fa-question-circle text-primary mb-3" style="font-size: 3rem;"></i>
                    <p>${message}</p>
                    ${warning ? `<div class="alert alert-warning">${warning}</div>` : ''}
                </div>
            `,
            type: 'confirm',
            onConfirm
        });
    }

    /**
     * Mostrar modal de información
     */
    showInfo(title, content, icon = 'info-circle') {
        this.createModal({
            id: 'infoModal',
            title,
            content,
            type: 'info',
            icon
        });
    }

    /**
     * Mostrar modal de error
     */
    showError(message, title = 'Error') {
        this.createModal({
            id: 'errorModal',
            title,
            content: `
                <div class="text-center">
                    <i class="fas fa-exclamation-triangle text-danger mb-3" style="font-size: 3rem;"></i>
                    <p>${message}</p>
                </div>
            `,
            type: 'info',
            icon: 'exclamation-triangle'
        });
    }
}

// Inicializar gestor de modales global
const modalManager = new ModalManager();

// Funciones globales de conveniencia
window.showModal = (modalId, type, data) => modalManager.openModal(modalId, type, data);
window.hideModal = (modalId) => modalManager.closeModal(modalId);
window.showConfirm = (options) => modalManager.showConfirm(options);
window.showInfo = (title, content, icon) => modalManager.showInfo(title, content, icon);
window.showError = (message, title) => modalManager.showError(message, title);
window.createModal = (options) => modalManager.createModal(options);
