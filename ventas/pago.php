<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

use App\Models\Titulo;
use App\Models\Venta;

if (empty($_SESSION['carrito']) || !is_array($_SESSION['carrito'])) {
    $_SESSION['cart_message'] = 'Agrega al menos un libro antes de continuar al pago.';
    redirect('ventas/carrito.php');
}

$tituloModel = new Titulo();
$ventaModel = new Venta();

$items = [];
$total = 0.0;

foreach ($_SESSION['carrito'] as $id => $cantidad) {
    $titulo = $tituloModel->find((int) $id);

    if ($titulo === null || (int) $titulo['stock'] < (int) $cantidad) {
        $_SESSION['cart_message'] = 'Uno de los libros ya no tiene suficientes unidades disponibles. Revisa tu carrito.';
        redirect('ventas/carrito.php');
    }

    $subtotal = (float) $titulo['precio'] * (int) $cantidad;

    $items[] = [
        'titulo' => $titulo,
        'cantidad' => (int) $cantidad,
        'subtotal' => $subtotal,
    ];

    $total += $subtotal;
}

$error = '';

$nombre = '';
$email = '';
$telefono = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim((string) ($_POST['nombre'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $telefono = trim((string) ($_POST['telefono'] ?? ''));
    $resultadoPago = (string) ($_POST['resultado_pago'] ?? '');

    if ($nombre === '' || mb_strlen($nombre) > 120) {
        $error = 'Introduce un nombre válido (máximo 120 caracteres).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $error = 'Introduce un correo electrónico válido.';
    } elseif (mb_strlen($telefono) > 20) {
        $error = 'El teléfono no puede superar los 20 caracteres.';
    } elseif (!in_array($resultadoPago, ['aprobado', 'rechazado'], true)) {
        $error = 'Selecciona un resultado de pago válido.';
    } else {
        if ($resultadoPago === 'rechazado') {
            $_SESSION['venta_resultado'] = [
                'estado' => 'rechazada',
                'id_venta' => null,
                'cliente' => $nombre,
                'mensaje' => 'El pago simulado fue rechazado. No se realizó ningún cargo ni se modificó el inventario.',
            ];

            redirect('ventas/resultado.php');
        }

        try {
            $saleId = $ventaModel->createApproved(
                $_SESSION['carrito'],
                [
                    'nombre' => $nombre,
                    'email' => $email,
                    'telefono' => $telefono,
                ]
            );

            $_SESSION['carrito'] = [];

            $_SESSION['venta_resultado'] = [
                'estado' => 'aprobada',
                'id_venta' => $saleId,
                'cliente' => $nombre,
                'mensaje' => 'El pago simulado fue aprobado y la compra se registró correctamente.',
            ];

            redirect('ventas/resultado.php');
        } catch (InvalidArgumentException $exception) {
            $error = $exception->getMessage();
        }
    }
}

$pageTitle = 'Finalizar compra';
$pageSubtitle = 'Completa tus datos y realiza el pago de prueba';
$activeNav = 'ventas';
$headerAction = '<a class="btn btn-light btn-sm" href="' . e(url('ventas/carrito.php')) . '"><i class="bi bi-arrow-left me-1"></i>Volver al carrito</a>';

require ROOT_PATH . '/includes/header.php';
?>

<section class="row g-4">
    <div class="col-12 col-lg-7">
        <div class="panel h-100">
            <div class="panel-header">
                <div>
                    <h2 class="panel-title">Datos del cliente</h2>
                    <p class="panel-subtitle">Información para registrar tu compra</p>
                </div>
                <span class="badge-soft neutral"><i class="bi bi-person me-1"></i>Cliente</span>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" action="<?= e(url('ventas/pago.php')) ?>">
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="nombre" class="form-label">Nombre completo</label>
                    <input
                        type="text"
                        class="form-control"
                        id="nombre"
                        name="nombre"
                        maxlength="120"
                        value="<?= e($nombre) ?>"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Correo electrónico</label>
                    <input
                        type="email"
                        class="form-control"
                        id="email"
                        name="email"
                        maxlength="150"
                        value="<?= e($email) ?>"
                        required
                    >
                </div>

                <div class="mb-4">
                    <label for="telefono" class="form-label">Teléfono (opcional)</label>
                    <input
                        type="tel"
                        class="form-control"
                        id="telefono"
                        name="telefono"
                        maxlength="20"
                        value="<?= e($telefono) ?>"
                    >
                </div>

                <div class="border rounded-3 p-3 mb-4">
                    <h3 class="h6 fw-semibold mb-2">
                        <i class="bi bi-credit-card me-1"></i>Pasarela de prueba
                    </h3>
                    <p class="small text-secondary mb-3">
                        Selecciona el resultado que deseas simular. No se utilizan tarjetas reales ni se realizan cargos.
                    </p>

                    <div class="form-check mb-2">
                        <input
                            class="form-check-input"
                            type="radio"
                            name="resultado_pago"
                            id="pago_aprobado"
                            value="aprobado"
                            checked
                        >
                        <label class="form-check-label" for="pago_aprobado">
                            <span class="fw-semibold">Pago aprobado</span>
                            <span class="d-block small text-secondary">Registrar compra y descontar existencias.</span>
                        </label>
                    </div>

                    <div class="form-check">
                        <input
                            class="form-check-input"
                            type="radio"
                            name="resultado_pago"
                            id="pago_rechazado"
                            value="rechazado"
                        >
                        <label class="form-check-label" for="pago_rechazado">
                            <span class="fw-semibold">Pago rechazado</span>
                            <span class="d-block small text-secondary">Simular un rechazo sin modificar el inventario.</span>
                        </label>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-shield-check me-1"></i>Confirmar pago de prueba
                </button>
            </form>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="panel">
            <div class="panel-header">
                <div>
                    <h2 class="panel-title">Resumen de compra</h2>
                    <p class="panel-subtitle"><?= count($items) ?> productos</p>
                </div>
                <i class="bi bi-bag-check fs-4 text-secondary"></i>
            </div>

            <?php foreach ($items as $item): ?>
                <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                    <div>
                        <div class="fw-semibold"><?= e($item['titulo']['titulo']) ?></div>
                        <small class="text-secondary">
                            <?= (int) $item['cantidad'] ?> × <?= e(format_money((float) $item['titulo']['precio'])) ?>
                        </small>
                    </div>
                    <div class="fw-semibold text-nowrap">
                        <?= e(format_money($item['subtotal'])) ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="d-flex justify-content-between align-items-center pt-3">
                <span class="fw-semibold">Total</span>
                <span class="fs-4 fw-bold"><?= e(format_money($total)) ?></span>
            </div>

            <div class="alert alert-info small mt-3 mb-0">
                <i class="bi bi-info-circle me-1"></i>
                Esta es una pasarela simulada. No se procesan pagos reales.
            </div>
        </div>
    </div>
</section>

<?php require ROOT_PATH . '/includes/footer.php'; ?>