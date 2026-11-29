<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

use App\Models\Titulo;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    render_error_page(405, 'Método no permitido', 'La eliminación de títulos solo se puede realizar desde el formulario correspondiente.');
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

if ($id === false) {
    render_error_page(400, 'Solicitud no válida', 'El identificador del título no es válido.');
}

$tituloModel = new Titulo();
$titulo = $tituloModel->find((int) $id);

if ($titulo === null) {
    render_error_page(404, 'Título no encontrado', 'El título que intentas eliminar no existe o ya fue eliminado.');
}

$tituloModel->delete((int) $id);

flash('success', 'El título «' . (string) $titulo['titulo'] . '» se eliminó correctamente.');
redirect('titulos/index.php');
