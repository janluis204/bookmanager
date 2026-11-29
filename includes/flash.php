<?php

declare(strict_types=1);

$flashes = get_flashes();
$flashIcons = [
    'success' => 'bi-check-circle-fill',
    'danger' => 'bi-exclamation-octagon-fill',
    'warning' => 'bi-exclamation-triangle-fill',
    'info' => 'bi-info-circle-fill',
];
?>
<?php if ($flashes !== []): ?>
    <div class="flash-stack" aria-live="polite">
        <?php foreach ($flashes as $flashMessage): ?>
            <?php
            $type = (string) ($flashMessage['type'] ?? 'info');
            $type = array_key_exists($type, $flashIcons) ? $type : 'info';
            $icon = $flashIcons[$type];
            ?>
            <div class="alert alert-<?= e($type) ?> alert-dismissible fade show app-alert" role="alert">
                <i class="bi <?= e($icon) ?> app-alert-icon"></i>
                <span><?= e((string) ($flashMessage['message'] ?? '')) ?></span>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
