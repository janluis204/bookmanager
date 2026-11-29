<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

use App\Models\Venta;

$idVenta = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$idVenta || $idVenta < 1) {
    redirect('ventas/historial.php');
}

$venta = (new Venta())->find($idVenta);

if ($venta === null) {
    flash('error', 'La venta solicitada no existe.');
    redirect('ventas/historial.php');
}

$pageTitle = 'Detalle de venta';
$pageSubtitle = 'Información completa de la operación';
$activeNav = 'ventas';
$headerAction = '<a class="btn btn-light btn-sm" href="' . e(url('ventas/historial.php')) . '"><i class="bi bi-arrow-left me-1"></i>Volver al historial</a>';

require ROOT_PATH . '/includes/header.php';
?>

<section class="panel">
    <div class="panel-header">
        <div>
            <h2 class="panel-title">Venta <?= e($venta['referencia_pago']) ?></h2>
            <p class="panel-subtitle">
                Registrada el <?= e(format_date($venta['created_at'])) ?>
            </p>
        </div>

        <span class="badge-soft success">
            <?= e(ucfirst($venta['estado'])) ?>
        </span>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-6">
            <div class="border rounded-3 p-3 h-100">
                <small class="text-secondary d-block mb-1">Información del cliente</small>
                <strong class="d-block"><?= e($venta['cliente_nombre']) ?></strong>
                <span class="text-secondary"><?= e($venta['cliente_email']) ?></span>

                <?php if (!empty($venta['cliente_telefono'])): ?>
                    <span class="d-block text-secondary">
                        <?= e($venta['cliente_telefono']) ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-12 col-md-6">
            <div class="border rounded-3 p-3 h-100">
                <small class="text-secondary d-block mb-1">Información del pago</small>
                <strong class="d-block">Pago simulado</strong>
                <span class="text-secondary">
                    Referencia: <?= e($venta['referencia_pago']) ?>
                </span>
                <span class="d-block text-secondary">
                    Estado: <?= e(ucfirst($venta['estado'])) ?>
                </span>
            </div>
        </div>
    </div>

    <h3 class="h5 fw-semibold mb-3">Libros de la venta</h3>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Libro</th>
                    <th class="text-end">Precio</th>
                    <th class="text-center">Cantidad</th>
                    <th class="text-end">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($venta['items'] as $item): ?>
                    <tr>
                        <td>
                            <strong><?= e($item['titulo']) ?></strong>
                            <small class="d-block text-secondary">
                                <?= e($item['autor']) ?>
                            </small>
                        </td>
                        <td class="text-end">
                            <?= e(format_money((float) $item['precio'])) ?>
                        </td>
                        <td class="text-center">
                            <?= (int) $item['cantidad'] ?>
                        </td>
                        <td class="text-end fw-semibold">
                            <?= e(format_money((float) $item['subtotal'])) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3" class="text-end">Total de la venta</th>
                    <th class="text-end fs-5">
                        <?= e(format_money((float) $venta['total'])) ?>
                    </th>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="d-flex flex-wrap gap-2 justify-content-end mt-4">
        <a href="<?= e(url('ventas/historial.php')) ?>" class="btn btn-light">
            <i class="bi bi-arrow-left me-1"></i>Volver al historial
        </a>
        <a href="<?= e(url('ventas/catalogo.php')) ?>" class="btn btn-primary">
            <i class="bi bi-shop me-1"></i>Ir a la tienda
        </a>
    </div>
</section>

<?php require ROOT_PATH . '/includes/footer.php'; ?>