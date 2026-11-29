<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

use App\Models\Publicador;
use App\Models\Titulo;

$tituloModel = new Titulo();
$publicadorModel = new Publicador();

$search = trim((string) ($_GET['q'] ?? ''));

$idPubRaw = $_GET['id_pub'] ?? '';
$idPub = $idPubRaw === '' ? null : filter_var($idPubRaw, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
if ($idPub === false) {
    $idPub = null;
}

$sortOptions = [
    'titulo-asc',
    'autor-asc',
    'editorial-asc',
    'reciente-desc',
    'precio-asc',
    'precio-desc',
    'stock-asc',
    'stock-desc',
];
$orden = (string) ($_GET['orden'] ?? 'titulo-asc');
if (!in_array($orden, $sortOptions, true)) {
    $orden = 'titulo-asc';
}

[$sort, $direction] = explode('-', $orden, 2);
$page = max(1, (int) ($_GET['page'] ?? 1));
$pagination = $tituloModel->paginate($search, $idPub, $sort, $direction, $page, 8);
$publicadores = $publicadorModel->all();

$pageTitle = 'Títulos';
$pageSubtitle = 'Catálogo de obras y existencias';
$activeNav = 'titulos';
$headerAction = '<a class="btn btn-primary btn-sm" href="' . e(url('titulos/create.php')) . '"><i class="bi bi-plus-lg me-1"></i>Nuevo título</a>';

$hasFilters = $search !== '' || $idPub !== null || $orden !== 'titulo-asc';

require ROOT_PATH . '/includes/header.php';
?>

<section class="panel">
    <div class="panel-header">
        <div>
            <h2 class="panel-title">Catálogo de títulos</h2>
            <p class="panel-subtitle"><?= e(format_number($pagination['total'])) ?> <?= $pagination['total'] === 1 ? 'título encontrado' : 'títulos encontrados' ?></p>
        </div>
        <span class="badge-soft neutral"><i class="bi bi-journal-bookmark"></i><?= e(format_number($pagination['total'])) ?> total</span>
    </div>

    <form class="list-toolbar" method="get" action="<?= e(url('titulos/index.php')) ?>">
        <div class="search-box">
            <i class="bi bi-search"></i>
            <input
                type="search"
                class="form-control"
                name="q"
                value="<?= e($search) ?>"
                placeholder="Buscar por título, autor o editorial…"
                aria-label="Buscar títulos"
            >
        </div>

        <select class="form-select filter-select" name="id_pub" aria-label="Filtrar por editorial" data-auto-submit>
            <option value="">Todas las editoriales</option>
            <?php foreach ($publicadores as $publicador): ?>
                <option value="<?= e((string) $publicador['id_pub']) ?>" <?= $idPub === (int) $publicador['id_pub'] ? 'selected' : '' ?>>
                    <?= e($publicador['nombre_pub']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select class="form-select filter-select" name="orden" aria-label="Ordenar títulos" data-auto-submit>
            <option value="titulo-asc" <?= $orden === 'titulo-asc' ? 'selected' : '' ?>>Título (A–Z)</option>
            <option value="autor-asc" <?= $orden === 'autor-asc' ? 'selected' : '' ?>>Autor (A–Z)</option>
            <option value="editorial-asc" <?= $orden === 'editorial-asc' ? 'selected' : '' ?>>Editorial (A–Z)</option>
            <option value="reciente-desc" <?= $orden === 'reciente-desc' ? 'selected' : '' ?>>Más recientes</option>
            <option value="precio-asc" <?= $orden === 'precio-asc' ? 'selected' : '' ?>>Precio (menor a mayor)</option>
            <option value="precio-desc" <?= $orden === 'precio-desc' ? 'selected' : '' ?>>Precio (mayor a menor)</option>
            <option value="stock-asc" <?= $orden === 'stock-asc' ? 'selected' : '' ?>>Stock (menor a mayor)</option>
            <option value="stock-desc" <?= $orden === 'stock-desc' ? 'selected' : '' ?>>Stock (mayor a menor)</option>
        </select>

        <button class="btn btn-primary" type="submit"><i class="bi bi-funnel me-1"></i>Filtrar</button>
        <?php if ($hasFilters): ?>
            <a class="btn btn-light" href="<?= e(url('titulos/index.php')) ?>"><i class="bi bi-x-lg me-1"></i>Limpiar</a>
        <?php endif; ?>
    </form>

    <?php if ($pagination['items'] === []): ?>
        <div class="empty-state">
            <span class="empty-icon"><i class="bi bi-journal-bookmark"></i></span>
            <?php if ($hasFilters): ?>
                <h3>Sin resultados</h3>
                <p>No encontramos títulos con los filtros seleccionados. Ajusta la búsqueda o límpialos para ver todo el catálogo.</p>
                <a class="btn btn-light btn-sm" href="<?= e(url('titulos/index.php')) ?>">Ver todo el catálogo</a>
            <?php else: ?>
                <h3>Aún no hay títulos registrados</h3>
                <p>Registra la primera obra para comenzar a controlar el inventario de la librería.</p>
                <a class="btn btn-primary btn-sm" href="<?= e(url('titulos/create.php')) ?>">
                    <i class="bi bi-plus-lg me-1"></i>Registrar título
                </a>
            <?php endif; ?>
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
                    <?php foreach ($pagination['items'] as $titulo): ?>
                        <?php
                        $stock = (int) $titulo['stock'];
                        if ($stock === 0) {
                            $stockClass = 'danger';
                            $stockLabel = 'Agotado';
                        } elseif ($stock <= 5) {
                            $stockClass = 'warning';
                            $stockLabel = $stock . ' uds.';
                        } else {
                            $stockClass = 'success';
                            $stockLabel = $stock . ' uds.';
                        }
                        ?>
                        <tr>
                            <td>
                                <div class="book-cell">
                                    <span class="book-avatar"><i class="bi bi-book"></i></span>
                                    <div>
                                        <span class="cell-title"><?= e(truncate_text((string) $titulo['titulo'], 52)) ?></span>
                                        <span class="cell-subtitle"><?= e($titulo['autor']) ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="text-secondary"><?= e(truncate_text((string) $titulo['nombre_pub'], 30)) ?></td>
                            <td class="text-end fw-semibold"><?= e(format_money((float) $titulo['precio'])) ?></td>
                            <td class="text-center">
                                <span class="badge-soft <?= e($stockClass) ?>"><?= e($stockLabel) ?></span>
                            </td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn-table" href="<?= e(url('titulos/edit.php?id=' . (int) $titulo['id_titulo'])) ?>" data-bs-toggle="tooltip" title="Editar título">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="post" action="<?= e(url('titulos/delete.php')) ?>" data-confirm="¿Eliminar el título «<?= e($titulo['titulo']) ?>»? Esta acción no se puede deshacer.">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= e((string) $titulo['id_titulo']) ?>">
                                        <button type="submit" class="btn-table danger" data-bs-toggle="tooltip" title="Eliminar título">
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
        $paginationPath = 'titulos/index.php';
        $paginationQuery = [
            'q' => $search,
            'id_pub' => $idPub,
            'orden' => $orden,
        ];
        require ROOT_PATH . '/includes/pagination.php';
        ?>
    <?php endif; ?>
</section>

<?php require ROOT_PATH . '/includes/footer.php'; ?>
