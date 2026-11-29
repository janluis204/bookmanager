<?php

declare(strict_types=1);
?>
        </main>

        <footer class="app-footer">
            <span>&copy; <?= e($currentYear) ?> <?= e(APP_NAME) ?>. Panel administrativo.</span>
            <span class="d-none d-md-inline">PHP <?= e(PHP_VERSION) ?> · MySQL 8 · PDO</span>
        </footer>
    </div>
</div>

<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="confirmModalLabel">Confirmar eliminación</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex gap-3">
                    <span class="confirm-icon"><i class="bi bi-exclamation-triangle"></i></span>
                    <p class="mb-0" id="confirmModalMessage">¿Deseas eliminar este registro? Esta acción no se puede deshacer.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" id="confirmModalOk">
                    <i class="bi bi-trash3 me-1"></i>Eliminar
                </button>
            </div>
        </div>
    </div>
</div>

<script src="<?= e(asset('assets/vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('assets/js/app.js')) ?>"></script>
</body>
</html>
