<?php

declare(strict_types=1);

$debug = $debug ?? false;
$errorDetail = $errorDetail ?? '';
$errorFile = $errorFile ?? '';
$errorLine = $errorLine ?? 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Error del sistema · <?= e(APP_NAME) ?></title>
    <link rel="icon" href="<?= e(asset('assets/img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('assets/vendor/bootstrap/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
</head>
<body class="error-page">
    <main class="error-card">
        <div class="error-icon"><i class="bi bi-database-exclamation"></i></div>
        <p class="error-code">500</p>
        <h1>No pudimos completar la operación</h1>
        <p class="text-secondary">
            Ocurrió un error interno. Revisa la conexión con la base de datos o contacta al administrador del sistema.
        </p>

        <?php if ($debug): ?>
            <div class="alert alert-warning text-start mt-4">
                <strong class="d-block mb-1">Detalle de depuración</strong>
                <code><?= e($errorDetail) ?></code>
                <?php if ($errorFile !== ''): ?>
                    <div class="small mt-2"><?= e($errorFile) ?>:<?= e((string) $errorLine) ?></div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <a class="btn btn-primary mt-3" href="<?= e(url('index.php')) ?>">
            <i class="bi bi-arrow-clockwise me-2"></i>Volver al panel
        </a>
    </main>
</body>
</html>
