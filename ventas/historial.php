<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

use App\Models\Venta;

$ventaModel = new Venta();

$page = max(1, (int) ($_GET['page'] ?? 1));
$pagination = $ventaModel->paginate($page, 10);

$pageTitle = 'Historial de ventas';
$pageSubtitle = 'Consulta las compras registradas en BookManager';
$activeNav = 'ventas';
$headerAction = '<a class="btn btn-primary btn-sm" href="' . e(url('ventas/catalogo.php')) . '"><i class="bi bi-shop me-1"></i>Ir a la tienda</a>';

require ROOT_PATH . '/includes/header.php';
?>

<section class="panel">
    <div class="panel-header">
        <div>
            <h2 class="panel-title">Ventas registradas</h2>
            <p class="panel-subtitle">
                <?= e(format_number($pagination['total'])) ?>
                <?= $pagination['total'] === 1 ? 'venta registrada' : 'ventas registradas' ?>
            </p>
        </div>
        <span class="badge-soft neutral">
            <i class="bi bi-receipt me-1"></i>Historial
        </span>
    </div>

    <?php if ($pagination['items'] === []): ?>
        <div class="empty-state">
            <span class="empty-icon"><i class="bi bi-receipt"></i></span>
            <h3>Aún no hay ventas</h3>
            <p>Cuando se apruebe una compra, aparecerá aquí.</p>
            <a href="<?= e(url('ventas/catalogo.php')) ?>" class="btn btn-primary btn-sm">
                Explorar catálogo
            </a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Referencia</th>
                        <th>Cliente</th>
                        <th>Fecha</th>
                        <th class="text-center">Productos</th>
                        <th class="text-end">Total</th>
                        <th class="text-center">Estado</th>
                        <th class="text-end">Detalle</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pagination['items'] as $venta): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($venta['referencia_pago']) ?></td>
                            <td>
                                <span class="cell-title"><?= e($venta['cliente_nombre']) ?></span>
                                <span class="cell-subtitle"><?= e($venta['cliente_email']) ?></span>
                            </td>
                            <td><?= e(format_date($venta['created_at'])) ?></td>
                            <td class="text-center"><?= (int) $venta['productos'] ?></td>
                            <td class="text-end fw-semibold"><?= e(format_money((float) $venta['total'])) ?></td>
                            <td class="text-center">
                                <span class="badge-soft success"><?= e(ucfirst($venta['estado'])) ?></span>
                            </td>
                            <td class="text-end">
                                <a
                                    href="<?= e(url('ventas/detalle.php?id=' . (int) $venta['id_venta'])) ?>"
                                    class="btn-table"
                                    title="Ver detalle"
                                >
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php
        $paginationPath = 'ventas/historial.php';
        $paginationQuery = [];
        require ROOT_PATH . '/includes/pagination.php';
        ?>
    <?php endif; ?>
</section>

<?php require ROOT_PATH . '/includes/footer.php'; ?>