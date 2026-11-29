<?php

declare(strict_types=1);

/**
 * @var array{items: array<int, array<string, mixed>>, total: int, page: int, pages: int, per_page: int} $pagination
 * @var string $paginationPath
 * @var array<string, scalar|null> $paginationQuery
 */

if (!isset($pagination) || $pagination['pages'] <= 1) {
    return;
}

$paginationPath = $paginationPath ?? 'index.php';
$paginationQuery = $paginationQuery ?? [];
$currentPage = (int) $pagination['page'];
$lastPage = (int) $pagination['pages'];
$from = (($currentPage - 1) * (int) $pagination['per_page']) + 1;
$to = min((int) $pagination['total'], $currentPage * (int) $pagination['per_page']);

$windowStart = max(1, $currentPage - 2);
$windowEnd = min($lastPage, $currentPage + 2);
?>
<div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 mt-4">
    <p class="text-secondary small mb-0">
        Mostrando <strong><?= e((string) $from) ?></strong>–<strong><?= e((string) $to) ?></strong>
        de <strong><?= e((string) $pagination['total']) ?></strong> registros
    </p>
    <nav aria-label="Paginación">
        <ul class="pagination pagination-sm mb-0">
            <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= e(page_url($paginationPath, $paginationQuery, max(1, $currentPage - 1))) ?>" aria-label="Anterior">
                    <i class="bi bi-chevron-left"></i>
                </a>
            </li>

            <?php if ($windowStart > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="<?= e(page_url($paginationPath, $paginationQuery, 1)) ?>">1</a>
                </li>
                <?php if ($windowStart > 2): ?>
                    <li class="page-item disabled"><span class="page-link">…</span></li>
                <?php endif; ?>
            <?php endif; ?>

            <?php for ($page = $windowStart; $page <= $windowEnd; $page++): ?>
                <li class="page-item <?= $page === $currentPage ? 'active' : '' ?>">
                    <a class="page-link" href="<?= e(page_url($paginationPath, $paginationQuery, $page)) ?>">
                        <?= e((string) $page) ?>
                    </a>
                </li>
            <?php endfor; ?>

            <?php if ($windowEnd < $lastPage): ?>
                <?php if ($windowEnd < $lastPage - 1): ?>
                    <li class="page-item disabled"><span class="page-link">…</span></li>
                <?php endif; ?>
                <li class="page-item">
                    <a class="page-link" href="<?= e(page_url($paginationPath, $paginationQuery, $lastPage)) ?>"><?= e((string) $lastPage) ?></a>
                </li>
            <?php endif; ?>

            <li class="page-item <?= $currentPage >= $lastPage ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= e(page_url($paginationPath, $paginationQuery, min($lastPage, $currentPage + 1))) ?>" aria-label="Siguiente">
                    <i class="bi bi-chevron-right"></i>
                </a>
            </li>
        </ul>
    </nav>
</div>
