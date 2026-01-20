<!--
Modal Base - Plantilla Reutilizable
Uso: Incluir en otras vistas para crear modales consistentes
-->

<!-- Modal Base -->
<div class="modal fade" id="<?= $modalId ?? 'modalBase' ?>" tabindex="-1" aria-labelledby="<?= $modalId ?? 'modalBase' ?>Label" aria-hidden="true">
    <div class="modal-dialog <?= $modalSize ?? 'modal-lg' ?>">
        <div class="modal-content">
            <!-- Header del Modal -->
            <div class="modal-header">
                <h5 class="modal-title" id="<?= $modalId ?? 'modalBase' ?>Label">
                    <?= $modalTitle ?? 'Título del Modal' ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            
            <!-- Body del Modal -->
            <div class="modal-body">
                <?php if (isset($modalContent)): ?>
                    <?= $modalContent ?>
                <?php else: ?>
                    <p>Contenido del modal aquí...</p>
                <?php endif; ?>
            </div>
            
            <!-- Footer del Modal -->
            <div class="modal-footer">
                <?php if (isset($modalButtons)): ?>
                    <?= $modalButtons ?>
                <?php else: ?>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="modalConfirm">Confirmar</button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Script para manejo del modal -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = new bootstrap.Modal(document.getElementById('<?= $modalId ?? 'modalBase' ?>'));
    
    // Función para mostrar el modal
    window.showModal = function(data = {}) {
        // Actualizar contenido si se proporciona
        if (data.title) {
            document.querySelector('#<?= $modalId ?? 'modalBase' ?>Label').textContent = data.title;
        }
        
        if (data.content) {
            document.querySelector('#<?= $modalId ?? 'modalBase' ?> .modal-body').innerHTML = data.content;
        }
        
        // Mostrar modal
        modal.show();
    };
    
    // Función para ocultar el modal
    window.hideModal = function() {
        modal.hide();
    };
    
    // Eventos del modal
    document.getElementById('<?= $modalId ?? 'modalBase' ?>').addEventListener('hidden.bs.modal', function() {
        // Limpiar contenido al cerrar
        if (typeof window.clearModalContent === 'function') {
            window.clearModalContent();
        }
    });
});
</script>
