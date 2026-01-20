<!--
Modal de Formulario - Plantilla Reutilizable
Uso: Para formularios dentro de modales (crear, editar, etc.)
-->

<!-- Modal de Formulario -->
<div class="modal fade" id="<?= $modalId ?? 'modalFormulario' ?>" tabindex="-1" aria-labelledby="<?= $modalId ?? 'modalFormulario' ?>Label" aria-hidden="true">
    <div class="modal-dialog <?= $modalSize ?? 'modal-lg' ?>">
        <div class="modal-content">
            <!-- Header del Modal -->
            <div class="modal-header">
                <h5 class="modal-title" id="<?= $modalId ?? 'modalFormulario' ?>Label">
                    <i class="fas fa-<?= $modalIcon ?? 'edit' ?> me-2"></i>
                    <?= $modalTitle ?? 'Formulario' ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            
            <!-- Formulario -->
            <form id="<?= $formId ?? 'formModal' ?>" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <!-- Mensajes de error -->
                    <div id="formErrors" class="alert alert-danger d-none" role="alert">
                        <ul class="mb-0" id="errorList"></ul>
                    </div>
                    
                    <!-- Contenido del formulario -->
                    <div id="formContent">
                        <?php if (isset($formContent)): ?>
                            <?= $formContent ?>
                        <?php else: ?>
                            <div class="mb-3">
                                <label for="campo1" class="form-label">Campo 1</label>
                                <input type="text" class="form-control" id="campo1" name="campo1" required>
                            </div>
                            <div class="mb-3">
                                <label for="campo2" class="form-label">Campo 2</label>
                                <textarea class="form-control" id="campo2" name="campo2" rows="3"></textarea>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Footer del Modal -->
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary" id="submitButton">
                        <i class="fas fa-save me-1"></i>
                        <span id="submitText"><?= $submitText ?? 'Guardar' ?></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Script para manejo del modal de formulario -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = new bootstrap.Modal(document.getElementById('<?= $modalId ?? 'modalFormulario' ?>'));
    const form = document.getElementById('<?= $formId ?? 'formModal' ?>');
    const formErrors = document.getElementById('formErrors');
    const errorList = document.getElementById('errorList');
    const submitButton = document.getElementById('submitButton');
    const submitText = document.getElementById('submitText');
    
    let formCallback = null;
    let isSubmitting = false;
    
    // Función para mostrar modal de formulario
    window.showFormModal = function(options = {}) {
        const {
            title = 'Formulario',
            icon = 'edit',
            content = '',
            action = '',
            method = 'POST',
            submitText = 'Guardar',
            onSubmit = null,
            data = {}
        } = options;
        
        // Actualizar título e icono
        document.querySelector('#<?= $modalId ?? 'modalFormulario' ?>Label').innerHTML = 
            `<i class="fas fa-${icon} me-2"></i>${title}`;
        
        // Actualizar formulario
        form.action = action;
        form.method = method;
        document.getElementById('submitText').textContent = submitText;
        
        // Actualizar contenido
        if (content) {
            document.getElementById('formContent').innerHTML = content;
        }
        
        // Llenar datos si se proporcionan
        if (data && Object.keys(data).length > 0) {
            fillFormData(data);
        }
        
        // Limpiar errores
        clearErrors();
        
        // Guardar callback
        formCallback = onSubmit;
        
        // Mostrar modal
        modal.show();
    };
    
    // Función para llenar formulario con datos
    function fillFormData(data) {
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
    
    // Función para limpiar errores
    function clearErrors() {
        formErrors.classList.add('d-none');
        errorList.innerHTML = '';
        
        // Remover clases de error de campos
        form.querySelectorAll('.is-invalid').forEach(field => {
            field.classList.remove('is-invalid');
        });
    }
    
    // Función para mostrar errores
    function showErrors(errors) {
        if (Array.isArray(errors)) {
            errors.forEach(error => {
                const li = document.createElement('li');
                li.textContent = error;
                errorList.appendChild(li);
            });
        } else if (typeof errors === 'object') {
            Object.keys(errors).forEach(field => {
                const fieldElement = form.querySelector(`[name="${field}"]`);
                if (fieldElement) {
                    fieldElement.classList.add('is-invalid');
                }
                
                const li = document.createElement('li');
                li.textContent = `${field}: ${errors[field]}`;
                errorList.appendChild(li);
            });
        } else {
            const li = document.createElement('li');
            li.textContent = errors;
            errorList.appendChild(li);
        }
        
        formErrors.classList.remove('d-none');
    }
    
    // Función para mostrar loading
    function showLoading(loading = true) {
        if (loading) {
            submitButton.disabled = true;
            submitText.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Guardando...';
            isSubmitting = true;
        } else {
            submitButton.disabled = false;
            submitText.innerHTML = '<i class="fas fa-save me-1"></i>Guardar';
            isSubmitting = false;
        }
    }
    
    // Evento de envío del formulario
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        if (isSubmitting) return;
        
        // Limpiar errores previos
        clearErrors();
        
        // Mostrar loading
        showLoading(true);
        
        // Preparar datos del formulario
        const formData = new FormData(form);
        
        // Agregar token CSRF si existe
        const csrfToken = document.querySelector('meta[name="csrf-token"]');
        if (csrfToken) {
            formData.append('csrf_token', csrfToken.getAttribute('content'));
        }
        
        // Realizar petición AJAX
        fetch(form.action, {
            method: form.method,
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            showLoading(false);
            
            if (data.success) {
                // Éxito
                modal.hide();
                
                // Ejecutar callback si existe
                if (formCallback && typeof formCallback === 'function') {
                    formCallback(data);
                }
                
                // Mostrar notificación de éxito
                if (typeof showNotification === 'function') {
                    showNotification(data.message || 'Operación exitosa', 'success');
                }
                
                // Recargar página o actualizar vista si se especifica
                if (data.redirect) {
                    window.location.href = data.url;
                } else if (data.update_view) {
                    updateView(data.target, data.content, data.method);
                }
            } else {
                // Error
                if (data.errors) {
                    showErrors(data.errors);
                } else {
                    showErrors(data.message || 'Error en la operación');
                }
            }
        })
        .catch(error => {
            showLoading(false);
            console.error('Error:', error);
            showErrors('Error de conexión. Inténtalo de nuevo.');
        });
    });
    
    // Limpiar formulario al cerrar modal
    document.getElementById('<?= $modalId ?? 'modalFormulario' ?>').addEventListener('hidden.bs.modal', function() {
        form.reset();
        clearErrors();
        formCallback = null;
        isSubmitting = false;
    });
});

// Función de conveniencia para formulario de creación
window.showCreateForm = function(options = {}) {
    window.showFormModal({
        title: 'Crear Nuevo',
        icon: 'plus',
        submitText: 'Crear',
        ...options
    });
};

// Función de conveniencia para formulario de edición
window.showEditForm = function(data, options = {}) {
    window.showFormModal({
        title: 'Editar',
        icon: 'edit',
        submitText: 'Actualizar',
        data: data,
        ...options
    });
};
</script>
