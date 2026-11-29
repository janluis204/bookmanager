<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

use App\Models\Tienda;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    render_error_page(405, 'Método no permitido', 'La eliminación de tiendas solo se puede realizar desde el formulario correspondiente.');
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

if ($id === false) {
    render_error_page(400, 'Solicitud no válida', 'El identificador de la tienda no es válido.');
}

$tiendaModel = new Tienda();
$tienda = $tiendaModel->find((int) $id);

if ($tienda === null) {
    render_error_page(404, 'Tienda no encontrada', 'La tienda que intentas eliminar no existe o ya fue eliminada.');
}

$tiendaModel->delete((int) $id);

flash('success', 'La tienda «' . (string) $tienda['nombre'] . '» se eliminó correctamente.');
redirect('tiendas/index.php');
