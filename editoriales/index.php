<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

use App\Models\Publicador;

$publicadorModel = new Publicador();
$editoriales = $publicadorModel->withTitleCounts(200);
$totalEditoriales = count($editoriales);
$totalTitulos = 0;
$maxTitulos = 1;

foreach ($editoriales as $editorial) {
    $totalTitulos += (int) $editorial['total_titulos'];
    $maxTitulos = max($maxTitulos, (int) $editorial['total_titulos']);
}

$pageTitle = 'Editoriales';
$pageSubtitle = 'Sellos editoriales asociados al catálogo';
$activeNav = 'editoriales';
$headerAction = '<a class="btn btn-primary btn-sm" href="' . e(url('titulos/create.php')) . '"><i class="bi bi-plus-lg me-1"></i>Nuevo título</a>';

require ROOT_PATH . '/includes/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6">
        <div class="stat-card">
            <div class="stat-top">
                <span class="stat-icon amber"><i class="bi bi-buildings"></i></span>
            </div>
            <p class="stat-label">Editoriales registradas</p>
            <p class="stat-value"><?= e(format_number($totalEditoriales)) ?></p>
            <p class="stat-hint">Disponibles para asociar títulos</p>
        </div>
    </div>
    <div class="col-12 col-sm-6">
        <div class="stat-card">
            <div class="stat-top">
                <span class="stat-icon emerald"><i class="bi bi-journal-bookmark"></i></span>
            </div>
            <p class="stat-label">Títulos vinculados</p>
            <p class="stat-value"><?= e(format_number($totalTitulos)) ?></p>
            <p class="stat-hint">Obras con editorial asignada</p>
        </div>
    </div>
</div>

<div class="alert alert-info app-alert mb-4" role="alert">
    <i class="bi bi-info-circle-fill app-alert-icon"></i>
    <span>
        Las editoriales se cargan desde la base de datos y se usan en el selector dinámico del formulario de títulos.
        Los datos iniciales están en <code>database/seed.sql</code>.
    </span>
</div>

<section class="panel">
    <div class="panel-header">
        <div>
            <h2 class="panel-title">Directorio de editoriales</h2>
            <p class="panel-subtitle">Distribución de títulos por sello editorial</p>
        </div>
        <span class="badge-soft neutral"><i class="bi bi-buildings"></i><?= e(format_number($totalEditoriales)) ?> total</span>
    </div>

    <?php if ($editoriales === []): ?>
        <div class="empty-state">
            <span class="empty-icon"><i class="bi bi-buildings"></i></span>
            <h3>No hay editoriales registradas</h3>
            <p>Importa el archivo <code>database/seed.sql</code> para cargar las editoriales iniciales del sistema.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Editorial</th>
                        <th>Contacto</th>
                        <th class="text-center">Títulos</th>
                        <th style="min-width: 180px;">Participación</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($editoriales as $editorial): ?>
                        <?php
                        $cantidad = (int) $editorial['total_titulos'];
                        $percent = (int) round(($cantidad / $maxTitulos) * 100);
                        ?>
                        <tr>
                            <td>
                                <div class="publisher-row">
                                    <span class="publisher-mark"><i class="bi bi-building"></i></span>
                                    <div>
                                        <span class="cell-title"><?= e($editorial['nombre_pub']) ?></span>
                                        <span class="cell-subtitle">Código #<?= e((string) $editorial['id_pub']) ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="text-secondary small"><?= e($editorial['contacto'] ?: 'Sin contacto registrado') ?></td>
                            <td class="text-center">
                                <span class="badge-soft <?= $cantidad > 0 ? 'success' : 'neutral' ?>">
                                    <?= e((string) $cantidad) ?> <?= $cantidad === 1 ? 'título' : 'títulos' ?>
                                </span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress progress-thin flex-grow-1" role="progressbar" aria-label="<?= e($editorial['nombre_pub']) ?>" aria-valuenow="<?= e((string) $cantidad) ?>" aria-valuemin="0" aria-valuemax="<?= e((string) $maxTitulos) ?>">
                                        <div class="progress-bar" style="width: <?= e((string) max(3, $percent)) ?>%"></div>
                                    </div>
                                    <span class="text-secondary small" style="min-width: 34px;"><?= e((string) $percent) ?>%</span>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require ROOT_PATH . '/includes/footer.php'; ?>
