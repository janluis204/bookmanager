<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

use App\Models\Venta;

$resultado = $_SESSION['venta_resultado'] ?? null;

if (!is_array($resultado)) {
    redirect('ventas/catalogo.php');
}

// Consumir el resultado para que no se vuelva a mostrar al recargar.
unset($_SESSION['venta_resultado']);

$venta = null;

if (
    ($resultado['estado'] ?? '') === 'aprobada'
    && isset($resultado['id_venta'])
) {
    $venta = (new Venta())->find((int) $resultado['id_venta']);

    if ($venta === null) {
        redirect('ventas/catalogo.php');
    }
}

$aprobada = ($resultado['estado'] ?? '') === 'aprobada';

$pageTitle = 'Resultado de la compra';
$pageSubtitle = 'Información de tu operación';
$activeNav = 'ventas';
$headerAction = '<a class="btn btn-light btn-sm" href="' . e(url('ventas/catalogo.php')) . '"><i class="bi bi-book me-1"></i>Volver al catálogo</a>';

require ROOT_PATH . '/includes/header.php';
?>

<section class="panel">
    <div class="text-center py-4">
        <?php if ($aprobada): ?>
            <div class="mb-3">
                <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success"
                      style="width: 76px; height: 76px; font-size: 2.5rem;">
                    <i class="bi bi-check-lg"></i>
                </span>
            </div>

            <h2 class="h3 fw-bold text-success">¡Compra realizada!</h2>
            <p class="text-secondary">
                <?= e($resultado['mensaje'] ?? 'El pago fue aprobado correctamente.') ?>
            </p>
        <?php else: ?>
            <div class="mb-3">
                <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger"
                      style="width: 76px; height: 76px; font-size: 2.5rem;">
                    <i class="bi bi-x-lg"></i>
                </span>
            </div>

            <h2 class="h3 fw-bold text-danger">Pago rechazado</h2>
            <p class="text-secondary">
                <?= e($resultado['mensaje'] ?? 'El pago simulado fue rechazado.') ?>
            </p>
        <?php endif; ?>
    </div>

    <?php if ($aprobada && $venta !== null): ?>
        <div class="border rounded-3 p-3 mb-4">
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <small class="text-secondary d-block">Referencia de venta</small>
                    <strong><?= e($venta['referencia_pago']) ?></strong>
                </div>
                <div class="col-12 col-md-6">
                    <small class="text-secondary d-block">Fecha</small>
                    <strong><?= e(format_date($venta['created_at'])) ?></strong>
                </div>
                <div class="col-12 col-md-6">
                    <small class="text-secondary d-block">Cliente</small>
                    <strong><?= e($venta['cliente_nombre']) ?></strong>
                </div>
                <div class="col-12 col-md-6">
                    <small class="text-secondary d-block">Correo</small>
                    <strong><?= e($venta['cliente_email']) ?></strong>
                </div>
                <div class="col-12">
                    <small class="text-secondary d-block">Estado</small>
                    <span class="badge-soft success">Aprobada</span>
                </div>
            </div>
        </div>

        <h3 class="h5 fw-semibold mb-3">Detalle de la compra</h3>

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
                                <small class="d-block text-secondary"><?= e($item['autor']) ?></small>
                            </td>
                            <td class="text-end"><?= e(format_money((float) $item['precio'])) ?></td>
                            <td class="text-center"><?= (int) $item['cantidad'] ?></td>
                            <td class="text-end fw-semibold"><?= e(format_money((float) $item['subtotal'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3" class="text-end">Total pagado</th>
                        <th class="text-end fs-5"><?= e(format_money((float) $venta['total'])) ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php else: ?>
        <div class="alert alert-info text-center">
            <i class="bi bi-info-circle me-1"></i>
            No se registró ninguna venta y las existencias de los libros permanecen intactas.
        </div>
    <?php endif; ?>

    <div class="d-flex flex-wrap justify-content-center gap-2 mt-4">
        <a href="<?= e(url('ventas/catalogo.php')) ?>" class="btn btn-primary">
            <i class="bi bi-book me-1"></i>Volver al catálogo
        </a>

        <?php if ($aprobada): ?>
            <a href="<?= e(url('ventas/historial.php')) ?>" class="btn btn-light">
                <i class="bi bi-clock-history me-1"></i>Ver historial de ventas
            </a>
        <?php else: ?>
            <a href="<?= e(url('ventas/carrito.php')) ?>" class="btn btn-light">
                <i class="bi bi-cart3 me-1"></i>Volver al carrito
            </a>
        <?php endif; ?>
    </div>
</section>

<?php require ROOT_PATH . '/includes/footer.php'; ?>