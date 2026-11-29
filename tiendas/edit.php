<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

use App\Models\Tienda;
use App\Support\Validator;

$tiendaModel = new Tienda();

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

if ($id === false) {
    render_error_page(400, 'Solicitud no válida', 'El identificador de la tienda no es válido.');
}

$tienda = $tiendaModel->find((int) $id);

if ($tienda === null) {
    render_error_page(404, 'Tienda no encontrada', 'La tienda solicitada no existe o fue eliminada.');
}

$errors = [];
$old = [
    'nombre' => (string) $tienda['nombre'],
    'direccion' => (string) ($tienda['direccion'] ?? ''),
    'telefono' => (string) ($tienda['telefono'] ?? ''),
    'email' => (string) ($tienda['email'] ?? ''),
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
        $tiendaModel->update((int) $id, [
            'nombre' => $old['nombre'],
            'direccion' => $old['direccion'] !== '' ? $old['direccion'] : null,
            'telefono' => $old['telefono'] !== '' ? $old['telefono'] : null,
            'email' => $old['email'] !== '' ? $old['email'] : null,
        ]);

        flash('success', 'Los datos de la tienda se actualizaron correctamente.');
        redirect('tiendas/index.php');
    }

    $errors = $validator->errors();
    http_response_code(422);
}

$pageTitle = 'Editar tienda';
$pageSubtitle = 'Actualizando: ' . (string) $tienda['nombre'];
$activeNav = 'tiendas';
$headerAction = '<a class="btn btn-light btn-sm" href="' . e(url('tiendas/index.php')) . '"><i class="bi bi-arrow-left me-1"></i>Volver</a>';

require ROOT_PATH . '/includes/header.php';
?>

<div class="row g-4">
    <div class="col-12 col-xl-8">
        <?php require ROOT_PATH . '/includes/form_errors.php'; ?>
        <?php
        $formAction = url('tiendas/edit.php?id=' . (int) $id);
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
                    <dd class="col-7 mb-2">#<?= e((string) $tienda['id_tienda']) ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Registrada</dt>
                    <dd class="col-7 mb-0"><?= e(format_date((string) $tienda['created_at'], true)) ?></dd>
                </dl>
            </div>

            <div class="panel">
                <div class="panel-body">
                    <h2 class="h6 fw-bold mb-2"><i class="bi bi-pencil-square me-2 text-primary"></i>Edición segura</h2>
                    <p class="text-secondary small mb-0">
                        Los cambios se validan antes de guardarse. Si un dato no cumple el formato, el formulario
                        se muestra nuevamente sin perder la información ingresada.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require ROOT_PATH . '/includes/footer.php'; ?>
