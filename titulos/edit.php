<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

use App\Models\Publicador;
use App\Models\Titulo;
use App\Support\Validator;

$tituloModel = new Titulo();
$publicadorModel = new Publicador();

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

if ($id === false) {
    render_error_page(400, 'Solicitud no válida', 'El identificador del título no es válido.');
}

$titulo = $tituloModel->find((int) $id);

if ($titulo === null) {
    render_error_page(404, 'Título no encontrado', 'El título solicitado no existe o fue eliminado.');
}

$publicadores = $publicadorModel->all();

$errors = [];
$old = [
    'titulo' => (string) $titulo['titulo'],
    'autor' => (string) $titulo['autor'],
    'id_pub' => (string) $titulo['id_pub'],
    'precio' => (string) $titulo['precio'],
    'stock' => (string) $titulo['stock'],
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $old = [
        'titulo' => trim((string) ($_POST['titulo'] ?? '')),
        'autor' => trim((string) ($_POST['autor'] ?? '')),
        'id_pub' => trim((string) ($_POST['id_pub'] ?? '')),
        'precio' => trim((string) ($_POST['precio'] ?? '')),
        'stock' => trim((string) ($_POST['stock'] ?? '')),
    ];

    $idPub = filter_var($old['id_pub'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);

    $validator = new Validator($old, [
        'titulo' => 'título',
        'autor' => 'autor',
        'id_pub' => 'editorial',
        'precio' => 'precio',
        'stock' => 'stock',
    ]);

    $validator
        ->required('titulo')
        ->maxLength('titulo', 200)
        ->required('autor')
        ->maxLength('autor', 150)
        ->required('id_pub')
        ->integer('id_pub', 1)
        ->custom(
            'id_pub',
            $idPub !== false && $publicadorModel->exists((int) $idPub),
            'La editorial seleccionada no existe.'
        )
        ->required('precio')
        ->decimal('precio', 0, 99999999.99)
        ->required('stock')
        ->integer('stock', 0, 1000000000);

    if ($validator->passes()) {
        $precio = (float) str_replace(',', '.', $old['precio']);

        $tituloModel->update((int) $id, [
            'titulo' => $old['titulo'],
            'autor' => $old['autor'],
            'id_pub' => (int) $idPub,
            'precio' => round($precio, 2),
            'stock' => (int) $old['stock'],
        ]);

        flash('success', 'El título se actualizó correctamente.');
        redirect('titulos/index.php');
    }

    $errors = $validator->errors();
    http_response_code(422);
}

$pageTitle = 'Editar título';
$pageSubtitle = 'Actualizando: ' . (string) $titulo['titulo'];
$activeNav = 'titulos';
$headerAction = '<a class="btn btn-light btn-sm" href="' . e(url('titulos/index.php')) . '"><i class="bi bi-arrow-left me-1"></i>Volver</a>';

require ROOT_PATH . '/includes/header.php';
?>

<div class="row g-4">
    <div class="col-12 col-xl-8">
        <?php require ROOT_PATH . '/includes/form_errors.php'; ?>
        <?php
        $formAction = url('titulos/edit.php?id=' . (int) $id);
        $isEdit = true;
        require __DIR__ . '/_form.php';
        ?>
    </div>

    <div class="col-12 col-xl-4">
        <div class="d-flex flex-column gap-4">
            <div class="help-card">
                <h2 class="h6 fw-bold mb-2"><i class="bi bi-info-circle me-2"></i>Información del registro</h2>
                <dl class="row mb-0 small">
                    <dt class="col-5 text-secondary fw-normal">Identificador</dt>
                    <dd class="col-7 mb-2">#<?= e((string) $titulo['id_titulo']) ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Editorial</dt>
                    <dd class="col-7 mb-2"><?= e($titulo['nombre_pub']) ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Registrado</dt>
                    <dd class="col-7 mb-0"><?= e(format_date((string) $titulo['created_at'], true)) ?></dd>
                </dl>
            </div>

            <div class="panel">
                <div class="panel-body">
                    <h2 class="h6 fw-bold mb-2"><i class="bi bi-box-seam me-2 text-warning"></i>Control de stock</h2>
                    <p class="text-secondary small mb-0">
                        Mantén el stock actualizado para que el panel muestre alertas cuando un título tenga
                        cinco unidades o menos.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require ROOT_PATH . '/includes/footer.php'; ?>
