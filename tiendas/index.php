<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

use App\Models\Tienda;

$tiendaModel = new Tienda();

$search = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$pagination = $tiendaModel->paginate($search, $page, 8);

$pageTitle = 'Tiendas';
$pageSubtitle = 'Gestión de puntos de venta de la librería';
$activeNav = 'tiendas';
$headerAction = '<a class="btn btn-primary btn-sm" href="' . e(url('tiendas/create.php')) . '"><i class="bi bi-plus-lg me-1"></i>Nueva tienda</a>';

require ROOT_PATH . '/includes/header.php';
?>

<section class="panel">
    <div class="panel-header">
        <div>
            <h2 class="panel-title">Directorio de tiendas</h2>
            <p class="panel-subtitle"><?= e(format_number($pagination['total'])) ?> <?= $pagination['total'] === 1 ? 'tienda registrada' : 'tiendas registradas' ?></p>
        </div>
        <span class="badge-soft neutral"><i class="bi bi-shop"></i><?= e(format_number($pagination['total'])) ?> total</span>
    </div>

    <form class="list-toolbar" method="get" action="<?= e(url('tiendas/index.php')) ?>">
        <div class="search-box">
            <i class="bi bi-search"></i>
            <input
                type="search"
                class="form-control"
                name="q"
                value="<?= e($search) ?>"
                placeholder="Buscar por nombre, dirección, teléfono o correo…"
                aria-label="Buscar tiendas"
            >
        </div>
        <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Buscar</button>
        <?php if ($search !== ''): ?>
            <a class="btn btn-light" href="<?= e(url('tiendas/index.php')) ?>"><i class="bi bi-x-lg me-1"></i>Limpiar</a>
        <?php endif; ?>
    </form>

    <?php if ($pagination['items'] === []): ?>
        <div class="empty-state">
            <span class="empty-icon"><i class="bi bi-shop"></i></span>
            <?php if ($search !== ''): ?>
                <h3>Sin resultados</h3>
                <p>No encontramos tiendas que coincidan con “<?= e($search) ?>”. Prueba con otro término de búsqueda.</p>
                <a class="btn btn-light btn-sm" href="<?= e(url('tiendas/index.php')) ?>">Ver todas las tiendas</a>
            <?php else: ?>
                <h3>Aún no hay tiendas registradas</h3>
                <p>Registra el primer punto de venta para comenzar a organizar la operación de la librería.</p>
                <a class="btn btn-primary btn-sm" href="<?= e(url('tiendas/create.php')) ?>">
                    <i class="bi bi-plus-lg me-1"></i>Registrar tienda
                </a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th style="width: 60px;">#</th>
                        <th>Tienda</th>
                        <th>Contacto</th>
                        <th>Registro</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pagination['items'] as $tienda): ?>
                        <tr>
                            <td class="text-secondary"><?= e((string) $tienda['id_tienda']) ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="publisher-mark"><i class="bi bi-shop"></i></span>
                                    <div>
                                        <span class="cell-title"><?= e($tienda['nombre']) ?></span>
                                        <span class="cell-subtitle"><?= e($tienda['direccion'] ?: 'Dirección no registrada') ?></span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php if (!empty($tienda['telefono'])): ?>
                                    <span class="d-block small"><i class="bi bi-telephone me-1 text-secondary"></i><?= e($tienda['telefono']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($tienda['email'])): ?>
                                    <span class="d-block small text-secondary"><i class="bi bi-envelope me-1"></i><?= e($tienda['email']) ?></span>
                                <?php endif; ?>
                                <?php if (empty($tienda['telefono']) && empty($tienda['email'])): ?>
                                    <span class="text-secondary">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-secondary small"><?= e(format_date((string) $tienda['created_at'])) ?></td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn-table" href="<?= e(url('tiendas/edit.php?id=' . (int) $tienda['id_tienda'])) ?>" data-bs-toggle="tooltip" title="Editar tienda">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="post" action="<?= e(url('tiendas/delete.php')) ?>" data-confirm="¿Eliminar la tienda «<?= e($tienda['nombre']) ?>»? Esta acción no se puede deshacer.">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= e((string) $tienda['id_tienda']) ?>">
                                        <button type="submit" class="btn-table danger" data-bs-toggle="tooltip" title="Eliminar tienda">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php
        $paginationPath = 'tiendas/index.php';
        $paginationQuery = ['q' => $search];
        require ROOT_PATH . '/includes/pagination.php';
        ?>
    <?php endif; ?>
</section>

<?php require ROOT_PATH . '/includes/footer.php'; ?>
