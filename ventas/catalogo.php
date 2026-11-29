<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

use App\Models\Titulo;

$tituloModel = new Titulo();

$catalogo = $tituloModel->paginate('', null, 'titulo', 'asc', 1, 50);

$pageTitle = 'Tienda online';
$pageSubtitle = 'Explora los libros disponibles para comprar';
$activeNav = 'ventas';
$headerAction = '<a class="btn btn-primary btn-sm" href="' . e(url('ventas/carrito.php')) . '"><i class="bi bi-cart3 me-1"></i>Ver carrito</a>';

require ROOT_PATH . '/includes/header.php';
?>

<section class="panel">
    <div class="panel-header">
        <div>
            <h2 class="panel-title">Catálogo de libros</h2>
            <p class="panel-subtitle">
                <?= e(format_number($catalogo['total'])) ?> libros disponibles en nuestro catálogo
            </p>
        </div>
        <span class="badge-soft neutral">
            <i class="bi bi-book me-1"></i>BookManager
        </span>
    </div>

    <?php if ($catalogo['items'] === []): ?>
        <div class="empty-state">
            <span class="empty-icon"><i class="bi bi-book"></i></span>
            <h3>No hay libros disponibles</h3>
            <p>Actualmente no hay títulos registrados en el catálogo.</p>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($catalogo['items'] as $titulo): ?>
                <?php $stock = (int) $titulo['stock']; ?>

                <div class="col-12 col-md-6 col-xl-4">
                    <article class="card h-100 border-0 shadow-sm">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex align-items-start justify-content-between mb-3">
                                <span class="book-avatar">
                                    <i class="bi bi-book"></i>
                                </span>

                                <?php if ($stock > 5): ?>
                                    <span class="badge-soft success">Disponible</span>
                                <?php elseif ($stock > 0): ?>
                                    <span class="badge-soft warning">Pocas unidades</span>
                                <?php else: ?>
                                    <span class="badge-soft danger">Agotado</span>
                                <?php endif; ?>
                            </div>

                            <h3 class="h5 fw-semibold">
                                <?= e($titulo['titulo']) ?>
                            </h3>

                            <p class="text-secondary mb-1">
                                <?= e($titulo['autor']) ?>
                            </p>

                            <p class="small text-secondary mb-3">
                                Editorial: <?= e($titulo['nombre_pub']) ?>
                            </p>

                            <div class="mt-auto">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="fs-5 fw-bold">
                                        <?= e(format_money((float) $titulo['precio'])) ?>
                                    </span>
                                    <small class="text-secondary">
                                        <?= $stock ?> disponibles
                                    </small>
                                </div>

                                <form method="post" action="<?= e(url('ventas/carrito.php')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="accion" value="agregar">
                                    <input type="hidden" name="id_titulo" value="<?= (int) $titulo['id_titulo'] ?>">

                                    <div class="d-flex gap-2">
                                        <input
                                            type="number"
                                            name="cantidad"
                                            class="form-control"
                                            value="1"
                                            min="1"
                                            max="<?= $stock ?>"
                                            aria-label="Cantidad"
                                            <?= $stock < 1 ? 'disabled' : '' ?>
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-primary flex-shrink-0"
                                            <?= $stock < 1 ? 'disabled' : '' ?>
                                        >
                                            <i class="bi bi-cart-plus me-1"></i>Agregar
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require ROOT_PATH . '/includes/footer.php'; ?>