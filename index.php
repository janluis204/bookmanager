<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

use App\Models\Publicador;
use App\Models\Tienda;
use App\Models\Titulo;

$tiendaModel = new Tienda();
$tituloModel = new Titulo();
$publicadorModel = new Publicador();

$totalTiendas = $tiendaModel->countAll();
$totalTitulos = $tituloModel->countAll();
$totalEditoriales = $publicadorModel->countAll();
$totalStock = $tituloModel->totalStock();
$valorInventario = $tituloModel->inventoryValue();

$titulosRecientes = $tituloModel->recent(5);
$stockBajo = $tituloModel->lowStock(5, 5);
$editoriales = $publicadorModel->withTitleCounts(4);

$maxTitulosEditorial = 1;
foreach ($editoriales as $editorial) {
    $maxTitulosEditorial = max($maxTitulosEditorial, (int) $editorial['total_titulos']);
}

$pageTitle = 'Panel de control';
$pageSubtitle = 'Resumen general de la librería';
$activeNav = 'dashboard';
$headerAction = '<a class="btn btn-primary btn-sm" href="' . e(url('titulos/create.php')) . '"><i class="bi bi-plus-lg me-1"></i>Nuevo título</a>';

require ROOT_PATH . '/includes/header.php';
?>

<section class="hero-card mb-4">
    <span class="hero-eyebrow"><i class="bi bi-calendar3"></i><?= e(format_date(date('Y-m-d'))) ?></span>
    <h2 class="hero-title">Todo tu catálogo, en un solo lugar.</h2>
    <p class="hero-text">
        Administra los puntos de venta, mantén actualizado el inventario y controla cada título junto a su editorial.
    </p>
    <div class="hero-meta">
        <div class="hero-meta-item">
            <span>Valor del inventario</span>
            <strong><?= e(format_money($valorInventario)) ?></strong>
        </div>
        <div class="hero-meta-item">
            <span>Unidades disponibles</span>
            <strong><?= e(format_number($totalStock)) ?></strong>
        </div>
        <div class="hero-meta-item">
            <span>Editoriales</span>
            <strong><?= e(format_number($totalEditoriales)) ?></strong>
        </div>
    </div>
</section>

<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <a class="stat-card" href="<?= e(url('tiendas/index.php')) ?>">
            <div class="stat-top">
                <span class="stat-icon indigo"><i class="bi bi-shop"></i></span>
                <i class="bi bi-arrow-up-right text-secondary"></i>
            </div>
            <p class="stat-label">Tiendas registradas</p>
            <p class="stat-value"><?= e(format_number($totalTiendas)) ?></p>
            <p class="stat-hint">Puntos de venta activos</p>
        </a>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <a class="stat-card" href="<?= e(url('titulos/index.php')) ?>">
            <div class="stat-top">
                <span class="stat-icon emerald"><i class="bi bi-journal-bookmark"></i></span>
                <i class="bi bi-arrow-up-right text-secondary"></i>
            </div>
            <p class="stat-label">Títulos en catálogo</p>
            <p class="stat-value"><?= e(format_number($totalTitulos)) ?></p>
            <p class="stat-hint">Obras registradas</p>
        </a>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <a class="stat-card" href="<?= e(url('editoriales/index.php')) ?>">
            <div class="stat-top">
                <span class="stat-icon amber"><i class="bi bi-buildings"></i></span>
                <i class="bi bi-arrow-up-right text-secondary"></i>
            </div>
            <p class="stat-label">Editoriales</p>
            <p class="stat-value"><?= e(format_number($totalEditoriales)) ?></p>
            <p class="stat-hint">Sellos editoriales</p>
        </a>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <a class="stat-card" href="<?= e(url('titulos/index.php?orden=stock-asc')) ?>">
            <div class="stat-top">
                <span class="stat-icon sky"><i class="bi bi-box-seam"></i></span>
                <i class="bi bi-arrow-up-right text-secondary"></i>
            </div>
            <p class="stat-label">Unidades en stock</p>
            <p class="stat-value"><?= e(format_number($totalStock)) ?></p>
            <p class="stat-hint">Existencias totales</p>
        </a>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-12 col-xl-8">
        <section class="panel h-100">
            <div class="panel-header">
                <div>
                    <h2 class="panel-title">Títulos recientes</h2>
                    <p class="panel-subtitle">Últimos registros añadidos al catálogo</p>
                </div>
                <a class="btn btn-light btn-sm" href="<?= e(url('titulos/index.php')) ?>">Ver todos</a>
            </div>

            <?php if ($titulosRecientes === []): ?>
                <div class="empty-state">
                    <span class="empty-icon"><i class="bi bi-journal-plus"></i></span>
                    <h3>Aún no hay títulos</h3>
                    <p>Registra el primer título para comenzar a construir el catálogo de la librería.</p>
                    <a class="btn btn-primary btn-sm" href="<?= e(url('titulos/create.php')) ?>">
                        <i class="bi bi-plus-lg me-1"></i>Registrar título
                    </a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Título</th>
                                <th>Editorial</th>
                                <th class="text-end">Precio</th>
                                <th class="text-center">Stock</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($titulosRecientes as $titulo): ?>
                                <?php
                                $stock = (int) $titulo['stock'];
                                $stockClass = $stock === 0 ? 'danger' : ($stock <= 5 ? 'warning' : 'success');
                                ?>
                                <tr>
                                    <td>
                                        <div class="book-cell">
                                            <span class="book-avatar"><i class="bi bi-book"></i></span>
                                            <div>
                                                <span class="cell-title"><?= e(truncate_text((string) $titulo['titulo'], 42)) ?></span>
                                                <span class="cell-subtitle"><?= e($titulo['autor']) ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-secondary"><?= e($titulo['nombre_pub']) ?></td>
                                    <td class="text-end"><?= e(format_money((float) $titulo['precio'])) ?></td>
                                    <td class="text-center">
                                        <span class="badge-soft <?= e($stockClass) ?>"><?= e((string) $stock) ?></span>
                                    </td>
                                    <td>
                                        <div class="row-actions">
                                            <a class="btn-table" href="<?= e(url('titulos/edit.php?id=' . (int) $titulo['id_titulo'])) ?>" data-bs-toggle="tooltip" title="Editar título">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <div class="col-12 col-xl-4">
        <div class="d-flex flex-column gap-4 h-100">
            <section class="inventory-card">
                <span class="inventory-label">Valor del inventario</span>
                <p class="inventory-value"><?= e(format_money($valorInventario)) ?></p>
                <p class="inventory-note">Calculado sobre <?= e(format_number($totalStock)) ?> unidades disponibles.</p>
            </section>

            <section class="panel flex-grow-1">
                <div class="panel-header">
                    <div>
                        <h2 class="panel-title">Accesos rápidos</h2>
                        <p class="panel-subtitle">Operaciones frecuentes</p>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="quick-actions">
                        <a class="quick-action" href="<?= e(url('tiendas/create.php')) ?>">
                            <span class="quick-action-icon"><i class="bi bi-shop-window"></i></span>
                            <span>
                                <strong>Registrar tienda</strong>
                                <small>Añadir un nuevo punto de venta</small>
                            </span>
                        </a>
                        <a class="quick-action" href="<?= e(url('titulos/create.php')) ?>">
                            <span class="quick-action-icon"><i class="bi bi-journal-plus"></i></span>
                            <span>
                                <strong>Registrar título</strong>
                                <small>Incorporar una obra al catálogo</small>
                            </span>
                        </a>
                        <a class="quick-action" href="<?= e(url('titulos/index.php?orden=stock-asc')) ?>">
                            <span class="quick-action-icon"><i class="bi bi-exclamation-triangle"></i></span>
                            <span>
                                <strong>Revisar stock bajo</strong>
                                <small>Detectar ejemplares por agotarse</small>
                            </span>
                        </a>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-12 col-xl-7">
        <section class="panel h-100">
            <div class="panel-header">
                <div>
                    <h2 class="panel-title">Stock bajo</h2>
                    <p class="panel-subtitle">Títulos con cinco unidades o menos</p>
                </div>
                <span class="badge-soft <?= $stockBajo === [] ? 'success' : 'warning' ?>">
                    <i class="bi bi-box-seam"></i><?= e((string) count($stockBajo)) ?> por revisar
                </span>
            </div>

            <?php if ($stockBajo === []): ?>
                <div class="empty-state py-4">
                    <span class="empty-icon"><i class="bi bi-check2-circle"></i></span>
                    <h3>Inventario en buen estado</h3>
                    <p>Ningún título se encuentra por debajo del umbral de stock definido.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Título</th>
                                <th>Editorial</th>
                                <th class="text-center">Stock</th>
                                <th class="text-end">Reponer</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($stockBajo as $titulo): ?>
                                <?php $stock = (int) $titulo['stock']; ?>
                                <tr>
                                    <td>
                                        <span class="cell-title"><?= e(truncate_text((string) $titulo['titulo'], 38)) ?></span>
                                        <span class="cell-subtitle"><?= e($titulo['autor']) ?></span>
                                    </td>
                                    <td class="text-secondary"><?= e(truncate_text((string) $titulo['nombre_pub'], 24)) ?></td>
                                    <td class="text-center">
                                        <span class="badge-soft <?= $stock === 0 ? 'danger' : 'warning' ?>">
                                            <?= e((string) $stock) ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <a class="btn-table" href="<?= e(url('titulos/edit.php?id=' . (int) $titulo['id_titulo'])) ?>" data-bs-toggle="tooltip" title="Actualizar stock">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <div class="col-12 col-xl-5">
        <section class="panel h-100">
            <div class="panel-header">
                <div>
                    <h2 class="panel-title">Catálogo por editorial</h2>
                    <p class="panel-subtitle">Distribución de títulos registrados</p>
                </div>
                <a class="btn btn-light btn-sm" href="<?= e(url('editoriales/index.php')) ?>">Ver todas</a>
            </div>

            <?php if ($editoriales === []): ?>
                <div class="empty-state py-4">
                    <span class="empty-icon"><i class="bi bi-buildings"></i></span>
                    <h3>Sin editoriales</h3>
                    <p>Importa los datos iniciales para asociar títulos a sus editoriales.</p>
                </div>
            <?php else: ?>
                <div class="panel-body">
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($editoriales as $editorial): ?>
                            <?php
                            $cantidad = (int) $editorial['total_titulos'];
                            $percent = (int) round(($cantidad / $maxTitulosEditorial) * 100);
                            ?>
                            <div>
                                <div class="d-flex align-items-center justify-content-between gap-3 mb-1">
                                    <span class="fw-semibold small"><?= e($editorial['nombre_pub']) ?></span>
                                    <span class="text-secondary small"><?= e((string) $cantidad) ?> <?= $cantidad === 1 ? 'título' : 'títulos' ?></span>
                                </div>
                                <div class="progress progress-thin" role="progressbar" aria-label="<?= e($editorial['nombre_pub']) ?>" aria-valuenow="<?= e((string) $cantidad) ?>" aria-valuemin="0" aria-valuemax="<?= e((string) $maxTitulosEditorial) ?>">
                                    <div class="progress-bar" style="width: <?= e((string) max(4, $percent)) ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php require ROOT_PATH . '/includes/footer.php'; ?>
