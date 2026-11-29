<?php

declare(strict_types=1);

/**
 * @var string $formAction
 * @var bool $isEdit
 * @var array<string, mixed> $old
 * @var array<string, string> $errors
 */
$isEdit = $isEdit ?? false;
$old = $old ?? [];
$errors = $errors ?? [];
$fieldError = static fn (string $field): ?string => $errors[$field] ?? null;
?>
<form method="post" action="<?= e($formAction) ?>" class="panel" novalidate data-submit-once>
    <?= csrf_field() ?>
    <div class="panel-header">
        <div>
            <h2 class="panel-title">Datos de la tienda</h2>
            <p class="panel-subtitle">Los campos marcados con <span class="required-mark">*</span> son obligatorios.</p>
        </div>
        <span class="badge-soft neutral"><i class="bi bi-shop"></i>Punto de venta</span>
    </div>

    <div class="panel-body">
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label" for="nombre">Nombre de la tienda <span class="required-mark">*</span></label>
                <input
                    type="text"
                    class="form-control <?= $fieldError('nombre') ? 'is-invalid' : '' ?>"
                    id="nombre"
                    name="nombre"
                    value="<?= e($old['nombre'] ?? '') ?>"
                    maxlength="100"
                    required
                    autofocus
                    placeholder="Ej. Librería Central"
                >
                <?php if ($fieldError('nombre')): ?>
                    <div class="invalid-feedback"><?= e($fieldError('nombre')) ?></div>
                <?php endif; ?>
            </div>

            <div class="col-12">
                <label class="form-label" for="direccion">Dirección</label>
                <textarea
                    class="form-control <?= $fieldError('direccion') ? 'is-invalid' : '' ?>"
                    id="direccion"
                    name="direccion"
                    rows="3"
                    maxlength="255"
                    placeholder="Calle, número, ciudad"
                ><?= e($old['direccion'] ?? '') ?></textarea>
                <?php if ($fieldError('direccion')): ?>
                    <div class="invalid-feedback"><?= e($fieldError('direccion')) ?></div>
                <?php endif; ?>
            </div>

            <div class="col-12 col-md-6">
                <label class="form-label" for="telefono">Teléfono</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                    <input
                        type="tel"
                        class="form-control <?= $fieldError('telefono') ? 'is-invalid' : '' ?>"
                        id="telefono"
                        name="telefono"
                        value="<?= e($old['telefono'] ?? '') ?>"
                        maxlength="20"
                        placeholder="+51 999 999 999"
                    >
                    <?php if ($fieldError('telefono')): ?>
                        <div class="invalid-feedback"><?= e($fieldError('telefono')) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-12 col-md-6">
                <label class="form-label" for="email">Correo electrónico</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input
                        type="email"
                        class="form-control <?= $fieldError('email') ? 'is-invalid' : '' ?>"
                        id="email"
                        name="email"
                        value="<?= e($old['email'] ?? '') ?>"
                        maxlength="120"
                        placeholder="contacto@tienda.com"
                    >
                    <?php if ($fieldError('email')): ?>
                        <div class="invalid-feedback"><?= e($fieldError('email')) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check2 me-1"></i><?= $isEdit ? 'Guardar cambios' : 'Registrar tienda' ?>
            </button>
            <a class="btn btn-light" href="<?= e(url('tiendas/index.php')) ?>">Cancelar</a>
        </div>
    </div>
</form>
