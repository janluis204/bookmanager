<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

use App\Models\Tienda;
use App\Support\Validator;

$tiendaModel = new Tienda();

$errors = [];
$old = [
    'nombre' => '',
    'direccion' => '',
    'telefono' => '',
    'email' => '',
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $old = [
        'nombre' => trim((string) ($_POST['nombre'] ?? '')),
        'direccion' => trim((string) ($_POST['direccion'] ?? '')),
        'telefono' => trim((string) ($_POST['telefono'] ?? '')),
        'email' => trim((string) ($_POST['email'] ?? '')),
    ];

    $validator = new Validator($old, [
        'nombre' => 'nombre',
        'direccion' => 'dirección',
        'telefono' => 'teléfono',
        'email' => 'correo electrónico',
    ]);

    $validator
        ->required('nombre')
        ->maxLength('nombre', 100)
        ->maxLength('direccion', 255)
        ->phone('telefono')
        ->email('email')
        ->maxLength('email', 120);

    if ($validator->passes()) {
        $tiendaModel->create([
            'nombre' => $old['nombre'],
            'direccion' => $old['direccion'] !== '' ? $old['direccion'] : null,
            'telefono' => $old['telefono'] !== '' ? $old['telefono'] : null,
            'email' => $old['email'] !== '' ? $old['email'] : null,
        ]);

        flash('success', 'La tienda «' . $old['nombre'] . '» se registró correctamente.');
        redirect('tiendas/index.php');
    }

    $errors = $validator->errors();
    http_response_code(422);
}

$pageTitle = 'Nueva tienda';
$pageSubtitle = 'Registrar un punto de venta';
$activeNav = 'tiendas';
$headerAction = '<a class="btn btn-light btn-sm" href="' . e(url('tiendas/index.php')) . '"><i class="bi bi-arrow-left me-1"></i>Volver</a>';

require ROOT_PATH . '/includes/header.php';
?>

<div class="row g-4">
    <div class="col-12 col-xl-8">
        <?php require ROOT_PATH . '/includes/form_errors.php'; ?>
        <?php
        $formAction = url('tiendas/create.php');
        $isEdit = false;
        require __DIR__ . '/_form.php';
        ?>
    </div>

    <div class="col-12 col-xl-4">
        <div class="d-flex flex-column gap-4">
            <div class="help-card">
                <h2 class="h6 fw-bold mb-2"><i class="bi bi-lightbulb me-2"></i>Consejos</h2>
                <ul class="mb-0 ps-3">
                    <li class="mb-2">Usa un nombre fácil de identificar, por ejemplo «Librería Central».</li>
                    <li class="mb-2">La dirección y el teléfono ayudan a ubicar cada punto de venta.</li>
                    <li>El correo electrónico debe tener un formato válido.</li>
                </ul>
            </div>

            <div class="panel">
                <div class="panel-body">
                    <h2 class="h6 fw-bold mb-2"><i class="bi bi-shield-check me-2 text-success"></i>Datos protegidos</h2>
                    <p class="text-secondary small mb-0">
                        El formulario incluye validación en servidor y un token CSRF. La información se guarda
                        mediante consultas preparadas para prevenir inyección SQL.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require ROOT_PATH . '/includes/footer.php'; ?>
