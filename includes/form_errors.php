<?php

declare(strict_types=1);

if (!isset($errors) || $errors === []) {
    return;
}
?>
<div class="alert alert-danger app-alert mb-3" role="alert">
    <i class="bi bi-exclamation-octagon-fill app-alert-icon"></i>
    <div>
        <strong class="d-block mb-1">Revisa la información del formulario</strong>
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
