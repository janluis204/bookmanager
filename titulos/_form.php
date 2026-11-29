<?php

declare(strict_types=1);

/**
 * @var string $formAction
 * @var bool $isEdit
 * @var array<string, mixed> $old
 * @var array<string, string> $errors
 * @var array<int, array<string, mixed>> $publicadores
 */
$isEdit = $isEdit ?? false;
$old = $old ?? [];
$errors = $errors ?? [];
$publicadores = $publicadores ?? [];
$fieldError = static fn (string $field): ?string => $errors[$field] ?? null;
?>
<form method="post" action="<?= e($formAction) ?>" class="panel" novalidate data-submit-once>
    <?= csrf_field() ?>
    <div class="panel-header">
        <div>
            <h2 class="panel-title">Información del título</h2>
            <p class="panel-subtitle">Los campos marcados con <span class="required-mark">*</span> son obligatorios.</p>
        </div>
        <span class="badge-soft neutral"><i class="bi bi-book"></i>Catálogo</span>
    </div>

    <div class="panel-body">
        <?php if ($publicadores === []): ?>
            <div class="alert alert-warning app-alert mb-3" role="alert">
                <i class="bi bi-exclamation-triangle-fill app-alert-icon"></i>
                <span>No hay editoriales registradas. Importa los datos iniciales desde <code>database/seed.sql</code> antes de crear títulos.</span>
            </div>
        <?php endif; ?>

        <div class="row g-3">
            <div class="col-12">
                <label class="form-label" for="titulo">Título de la obra <span class="required-mark">*</span></label>
                <input
                    type="text"
                    class="form-control <?= $fieldError('titulo') ? 'is-invalid' : '' ?>"
                    id="titulo"
                    name="titulo"
                    value="<?= e($old['titulo'] ?? '') ?>"
                    maxlength="200"
                    required
                    autofocus
                    placeholder="Ej. Cien años de soledad"
                >
                <?php if ($fieldError('titulo')): ?>
                    <div class="invalid-feedback"><?= e($fieldError('titulo')) ?></div>
                <?php endif; ?>
            </div>

            <div class="col-12 col-md-6">
                <label class="form-label" for="autor">Autor <span class="required-mark">*</span></label>
                <input
                    type="text"
                    class="form-control <?= $fieldError('autor') ? 'is-invalid' : '' ?>"
                    id="autor"
                    name="autor"
                    value="<?= e($old['autor'] ?? '') ?>"
                    maxlength="150"
                    required
                    placeholder="Ej. Gabriel García Márquez"
                >
                <?php if ($fieldError('autor')): ?>
                    <div class="invalid-feedback"><?= e($fieldError('autor')) ?></div>
                <?php endif; ?>
            </div>

            <div class="col-12 col-md-6">
                <label class="form-label" for="id_pub">Editorial <span class="required-mark">*</span></label>
                <select
                    class="form-select <?= $fieldError('id_pub') ? 'is-invalid' : '' ?>"
                    id="id_pub"
                    name="id_pub"
                    required
                    <?= $publicadores === [] ? 'disabled' : '' ?>
                >
                    <option value="">Selecciona una editorial</option>
                    <?php foreach ($publicadores as $publicador): ?>
                        <option
                            value="<?= e((string) $publicador['id_pub']) ?>"
                            <?= (string) ($old['id_pub'] ?? '') === (string) $publicador['id_pub'] ? 'selected' : '' ?>
                        >
                            <?= e($publicador['nombre_pub']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($fieldError('id_pub')): ?>
                    <div class="invalid-feedback"><?= e($fieldError('id_pub')) ?></div>
                <?php endif; ?>
                <div class="form-text">La lista se obtiene dinámicamente de la tabla <code>publicadores</code>.</div>
            </div>

            <div class="col-12 col-md-6">
                <label class="form-label" for="precio">Precio unitario <span class="required-mark">*</span></label>
                <div class="input-group">
                    <span class="input-group-text"><?= e(APP_CURRENCY) ?></span>
                    <input
                        type="number"
                        class="form-control <?= $fieldError('precio') ? 'is-invalid' : '' ?>"
                        id="precio"
                        name="precio"
                        value="<?= e($old['precio'] ?? '') ?>"
                        min="0"
                        max="99999999.99"
                        step="0.01"
                        required
                        placeholder="0.00"
                    >
                    <?php if ($fieldError('precio')): ?>
                        <div class="invalid-feedback"><?= e($fieldError('precio')) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-12 col-md-6">
                <label class="form-label" for="stock">Stock disponible <span class="required-mark">*</span></label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-box-seam"></i></span>
                    <input
                        type="number"
                        class="form-control <?= $fieldError('stock') ? 'is-invalid' : '' ?>"
                        id="stock"
                        name="stock"
                        value="<?= e($old['stock'] ?? '') ?>"
                        min="0"
                        max="1000000000"
                        step="1"
                        required
                        placeholder="0"
                    >
                    <?php if ($fieldError('stock')): ?>
                        <div class="invalid-feedback"><?= e($fieldError('stock')) ?></div>
                    <?php endif; ?>
                </div>
                <div class="form-text">Un stock de 5 unidades o menos se marca como bajo.</div>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary" <?= $publicadores === [] ? 'disabled' : '' ?>>
                <i class="bi bi-check2 me-1"></i><?= $isEdit ? 'Guardar cambios' : 'Registrar título' ?>
            </button>
            <a class="btn btn-light" href="<?= e(url('titulos/index.php')) ?>">Cancelar</a>
        </div>
    </div>
</form>
