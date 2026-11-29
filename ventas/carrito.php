<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

use App\Models\Titulo;

$tituloModel = new Titulo();

if (!isset($_SESSION['carrito']) || !is_array($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

$mensaje = $_SESSION['cart_message'] ?? '';
unset($_SESSION['cart_message']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = (string) ($_POST['accion'] ?? '');
    $id = filter_var($_POST['id_titulo'] ?? '', FILTER_VALIDATE_INT);

    if ($accion === 'vaciar') {
        $_SESSION['carrito'] = [];
        $_SESSION['cart_message'] = 'El carrito se ha vaciado.';
        redirect('ventas/carrito.php');
    }

    if ($id === false || $id < 1) {
        $_SESSION['cart_message'] = 'El producto seleccionado no es válido.';
        redirect('ventas/carrito.php');
    }

    $titulo = $tituloModel->find($id);

    if ($titulo === null) {
        $_SESSION['cart_message'] = 'El libro seleccionado ya no existe.';
        redirect('ventas/carrito.php');
    }

    $stock = (int) $titulo['stock'];

    if ($accion === 'agregar') {
        $cantidad = filter_var($_POST['cantidad'] ?? 1, FILTER_VALIDATE_INT);

        if ($cantidad === false || $cantidad < 1) {
            $_SESSION['cart_message'] = 'La cantidad indicada no es válida.';
        } elseif ($stock < 1) {
            $_SESSION['cart_message'] = 'Este libro está agotado.';
        } else {
            $actual = (int) ($_SESSION['carrito'][$id] ?? 0);
            $nuevaCantidad = $actual + $cantidad;

            if ($nuevaCantidad > $stock) {
                $_SESSION['cart_message'] = 'No hay suficientes unidades disponibles.';
            } else {
                $_SESSION['carrito'][$id] = $nuevaCantidad;
                $_SESSION['cart_message'] = 'Libro agregado al carrito correctamente.';
            }
        }
    } elseif ($accion === 'actualizar') {
        $cantidad = filter_var($_POST['cantidad'] ?? '', FILTER_VALIDATE_INT);

        if ($cantidad === false || $cantidad < 1) {
            $_SESSION['cart_message'] = 'La cantidad indicada no es válida.';
        } elseif ($cantidad > $stock) {
            $_SESSION['cart_message'] = 'No hay suficientes unidades disponibles.';
        } else {
            $_SESSION['carrito'][$id] = $cantidad;
            $_SESSION['cart_message'] = 'Cantidad actualizada.';
        }
    } elseif ($accion === 'eliminar') {
        unset($_SESSION['carrito'][$id]);
        $_SESSION['cart_message'] = 'Producto eliminado del carrito.';
    }

    redirect('ventas/carrito.php');
}

$items = [];
$total = 0.0;
$totalUnidades = 0;

foreach ($_SESSION['carrito'] as $id => $cantidad) {
    $titulo = $tituloModel->find((int) $id);

    if ($titulo === null || (int) $titulo['stock'] < 1) {
        unset($_SESSION['carrito'][$id]);
        continue;
    }

    $cantidad = (int) $cantidad;
    $precio = (float) $titulo['precio'];
    $subtotal = $precio * $cantidad;

    $items[] = [
        'titulo' => $titulo,
        'cantidad' => $cantidad,
        'subtotal' => $subtotal,
    ];

    $total += $subtotal;
    $totalUnidades += $cantidad;
}

$pageTitle = 'Carrito de compras';
$pageSubtitle = 'Revisa los libros que deseas comprar';
$activeNav = 'ventas';
$headerAction = '<a class="btn btn-light btn-sm" href="' . e(url('ventas/catalogo.php')) . '"><i class="bi bi-arrow-left me-1"></i>Seguir comprando</a>';

require ROOT_PATH . '/includes/header.php';
?>

<section class="panel">
    <div class="panel-header">
        <div>
            <h2 class="panel-title">Tu carrito</h2>
            <p class="panel-subtitle">
                <?= e((string) $totalUnidades) ?>
                <?= $totalUnidades === 1 ? 'unidad seleccionada' : 'unidades seleccionadas' ?>
            </p>
        </div>

        <span class="badge-soft neutral">
            <i class="bi bi-cart3 me-1"></i><?= count($items) ?> productos
        </span>
    </div>

    <?php if ($mensaje !== ''): ?>
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <?= e($mensaje) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    <?php endif; ?>

    <?php if ($items === []): ?>
        <div class="empty-state">
            <span class="empty-icon"><i class="bi bi-cart"></i></span>
            <h3>Tu carrito está vacío</h3>
            <p>Explora nuestro catálogo y agrega los libros que quieras comprar.</p>
            <a class="btn btn-primary btn-sm" href="<?= e(url('ventas/catalogo.php')) ?>">
                <i class="bi bi-book me-1"></i>Explorar catálogo
            </a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Libro</th>
                        <th class="text-end">Precio</th>
                        <th class="text-center">Cantidad</th>
                        <th class="text-end">Subtotal</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <?php $titulo = $item['titulo']; ?>
                        <tr>
                            <td>
                                <div class="book-cell">
                                    <span class="book-avatar"><i class="bi bi-book"></i></span>
                                    <div>
                                        <span class="cell-title"><?= e($titulo['titulo']) ?></span>
                                        <span class="cell-subtitle"><?= e($titulo['autor']) ?></span>
                                    </div>
                                </div>
                            </td>

                            <td class="text-end fw-semibold">
                                <?= e(format_money((float) $titulo['precio'])) ?>
                            </td>

                            <td class="text-center">
                                <form method="post" action="<?= e(url('ventas/carrito.php')) ?>" class="d-flex justify-content-center gap-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="accion" value="actualizar">
                                    <input type="hidden" name="id_titulo" value="<?= (int) $titulo['id_titulo'] ?>">
                                    <input
                                        type="number"
                                        name="cantidad"
                                        class="form-control form-control-sm"
                                        style="max-width: 85px"
                                        min="1"
                                        max="<?= (int) $titulo['stock'] ?>"
                                        value="<?= (int) $item['cantidad'] ?>"
                                        aria-label="Cantidad de <?= e($titulo['titulo']) ?>"
                                    >
                                    <button type="submit" class="btn btn-light btn-sm" title="Actualizar cantidad">
                                        <i class="bi bi-arrow-repeat"></i>
                                    </button>
                                </form>
                            </td>

                            <td class="text-end fw-semibold">
                                <?= e(format_money((float) $item['subtotal'])) ?>
                            </td>

                            <td class="text-end">
                                <form method="post" action="<?= e(url('ventas/carrito.php')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="accion" value="eliminar">
                                    <input type="hidden" name="id_titulo" value="<?= (int) $titulo['id_titulo'] ?>">
                                    <button type="submit" class="btn-table danger" title="Eliminar producto">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 border-top pt-3">
            <form method="post" action="<?= e(url('ventas/carrito.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="accion" value="vaciar">
                <button type="submit" class="btn btn-light btn-sm">
                    <i class="bi bi-trash3 me-1"></i>Vaciar carrito
                </button>
            </form>

            <div class="text-md-end">
                <p class="text-secondary mb-1">Total de la compra</p>
                <h3 class="fw-bold mb-3"><?= e(format_money($total)) ?></h3>
                <a href="<?= e(url('ventas/pago.php')) ?>" class="btn btn-primary">
                    Continuar al pago <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php require ROOT_PATH . '/includes/footer.php'; ?>