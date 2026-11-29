<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

use App\Models\Publicador;
use App\Models\Titulo;
use App\Support\Validator;

$tituloModel = new Titulo();
$publicadorModel = new Publicador();
$publicadores = $publicadorModel->all();

$errors = [];
$old = [
    'titulo' => '',
    'autor' => '',
    'id_pub' => '',
    'precio' => '',
    'stock' => '',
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

        $tituloModel->create([
            'titulo' => $old['titulo'],
            'autor' => $old['autor'],
            'id_pub' => (int) $idPub,
            'precio' => round($precio, 2),
            'stock' => (int) $old['stock'],
        ]);

        flash('success', 'El título «' . $old['titulo'] . '» se registró correctamente.');
        redirect('titulos/index.php');
    }

    $errors = $validator->errors();
    http_response_code(422);
}

$pageTitle = 'Nuevo título';
$pageSubtitle = 'Registrar una obra en el catálogo';
$activeNav = 'titulos';
$headerAction = '<a class="btn btn-light btn-sm" href="' . e(url('titulos/index.php')) . '"><i class="bi bi-arrow-left me-1"></i>Volver</a>';

require ROOT_PATH . '/includes/header.php';
?>

<div class="row g-4">
    <div class="col-12 col-xl-8">
        <?php require ROOT_PATH . '/includes/form_errors.php'; ?>
        <?php
        $formAction = url('titulos/create.php');
        $isEdit = false;
        require __DIR__ . '/_form.php';
        ?>
    </div>

    <div class="col-12 col-xl-4">
        <div class="d-flex flex-column gap-4">
            <div class="help-card">
                <h2 class="h6 fw-bold mb-2"><i class="bi bi-lightbulb me-2"></i>Buenas prácticas</h2>
                <ul class="mb-0 ps-3">
                    <li class="mb-2">Escribe el título completo, sin abreviaturas innecesarias.</li>
                    <li class="mb-2">Selecciona la editorial correcta; la relación se guarda con clave foránea.</li>
                    <li class="mb-2">El precio debe ser mayor o igual a cero y admite dos decimales.</li>
                    <li>El stock se actualiza desde la edición del título.</li>
                </ul>
            </div>

            <div class="panel">
                <div class="panel-body">
                    <h2 class="h6 fw-bold mb-2"><i class="bi bi-link-45deg me-2 text-primary"></i>Relación editorial</h2>
                    <p class="text-secondary small mb-0">
                        Cada título pertenece a una editorial registrada en la tabla <code>publicadores</code>.
                        El selector se genera dinámicamente con los datos actuales.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require ROOT_PATH . '/includes/footer.php'; ?>
