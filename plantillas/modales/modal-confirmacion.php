<!--
Modal de Confirmación - Plantilla Reutilizable
Uso: Para confirmar acciones críticas (eliminar, desactivar, etc.)
-->

<!-- Modal de Confirmación -->
<div class="modal fade" id="<?= $modalId ?? 'modalConfirmacion' ?>" tabindex="-1" aria-labelledby="<?= $modalId ?? 'modalConfirmacion' ?>Label" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <!-- Header del Modal -->
            <div class="modal-header">
                <h5 class="modal-title" id="<?= $modalId ?? 'modalConfirmacion' ?>Label">
                    <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                    <?= $modalTitle ?? 'Confirmar Acción' ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            
            <!-- Body del Modal -->
            <div class="modal-body">
                <div class="text-center">
                    <div class="mb-3">
                        <i class="fas fa-question-circle text-primary" style="font-size: 3rem;"></i>
                    </div>
                    <p class="mb-3" id="confirmMessage">
                        <?= $confirmMessage ?? '¿Estás seguro de que deseas realizar esta acción?' ?>
                    </p>
                    <div class="alert alert-warning" id="confirmWarning" style="display: none;">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <span id="warningText">Esta acción no se puede deshacer.</span>
                    </div>
                </div>
            </div>
            
            <!-- Footer del Modal -->
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i>Cancelar
                </button>
                <button type="button" class="btn btn-danger" id="confirmButton">
                    <i class="fas fa-check me-1"></i>Confirmar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Script para manejo del modal de confirmación -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = new bootstrap.Modal(document.getElementById('<?= $modalId ?? 'modalConfirmacion' ?>'));
    let confirmCallback = null;
    let cancelCallback = null;
    
    // Función para mostrar modal de confirmación
    window.showConfirmModal = function(options = {}) {
        const {
            title = 'Confirmar Acción',
            message = '¿Estás seguro de que deseas realizar esta acción?',
            warning = null,
            confirmText = 'Confirmar',
            confirmClass = 'btn-danger',
            onConfirm = null,
            onCancel = null
        } = options;
        
        // Actualizar contenido
        document.querySelector('#<?= $modalId ?? 'modalConfirmacion' ?>Label').innerHTML = 
            `<i class="fas fa-exclamation-triangle text-warning me-2"></i>${title}`;
        
        document.getElementById('confirmMessage').textContent = message;
        
        // Mostrar/ocultar advertencia
        const warningDiv = document.getElementById('confirmWarning');
        if (warning) {
            document.getElementById('warningText').textContent = warning;
            warningDiv.style.display = 'block';
        } else {
            warningDiv.style.display = 'none';
        }
        
        // Actualizar botón de confirmación
        const confirmBtn = document.getElementById('confirmButton');
        confirmBtn.textContent = confirmText;
        confirmBtn.className = `btn ${confirmClass}`;
        
        // Guardar callbacks
        confirmCallback = onConfirm;
        cancelCallback = onCancel;
        
        // Mostrar modal
        modal.show();
    };
    
    // Evento del botón de confirmación
    document.getElementById('confirmButton').addEventListener('click', function() {
        if (confirmCallback && typeof confirmCallback === 'function') {
            confirmCallback();
        }
        modal.hide();
    });
    
    // Evento del botón de cancelar
    document.querySelector('[data-bs-dismiss="modal"]').addEventListener('click', function() {
        if (cancelCallback && typeof cancelCallback === 'function') {
            cancelCallback();
        }
    });
    
    // Limpiar callbacks al cerrar
    document.getElementById('<?= $modalId ?? 'modalConfirmacion' ?>').addEventListener('hidden.bs.modal', function() {
        confirmCallback = null;
        cancelCallback = null;
    });
});

// Función de conveniencia para confirmar eliminación
window.confirmDelete = function(itemName, deleteCallback) {
    window.showConfirmModal({
        title: 'Eliminar Elemento',
        message: `¿Estás seguro de que deseas eliminar "${itemName}"?`,
        warning: 'Esta acción no se puede deshacer.',
        confirmText: 'Eliminar',
        confirmClass: 'btn-danger',
        onConfirm: deleteCallback
    });
};

// Función de conveniencia para confirmar desactivación
window.confirmDeactivate = function(itemName, deactivateCallback) {
    window.showConfirmModal({
        title: 'Desactivar Elemento',
        message: `¿Estás seguro de que deseas desactivar "${itemName}"?`,
        warning: 'El elemento quedará inactivo pero no se eliminará.',
        confirmText: 'Desactivar',
        confirmClass: 'btn-warning',
        onConfirm: deactivateCallback
    });
};
</script>
