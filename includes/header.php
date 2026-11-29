<?php

declare(strict_types=1);

$pageTitle = $pageTitle ?? 'Panel de control';
$pageSubtitle = $pageSubtitle ?? 'Administración de la librería';
$activeNav = $activeNav ?? '';
$headerAction = $headerAction ?? '<a class="btn btn-primary btn-sm d-none d-sm-inline-flex" href="' . e(url('titulos/create.php')) . '"><i class="bi bi-plus-lg me-1"></i>Nuevo título</a>';
$currentYear = date('Y');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="BookManager · Sistema de gestión de librería">
    <title><?= e($pageTitle) ?> · <?= e(APP_NAME) ?></title>
    <link rel="icon" href="<?= e(asset('assets/img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('assets/vendor/bootstrap/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="appSidebar" aria-labelledby="appSidebarLabel">
        <div class="sidebar-brand">
            <a class="brand-link" href="<?= e(url('index.php')) ?>" id="appSidebarLabel">
                <span class="brand-mark"><i class="bi bi-book-half"></i></span>
                <span>
                    <span class="brand-name"><?= e(APP_NAME) ?></span>
                    <span class="brand-caption">Gestión de librería</span>
                </span>
            </a>
            <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#appSidebar" aria-label="Cerrar menú"></button>
        </div>

        <nav class="sidebar-nav" aria-label="Navegación principal">
            <span class="nav-section">Principal</span>
            <a class="sidebar-link <?= e(nav_active('dashboard', $activeNav)) ?>" href="<?= e(url('index.php')) ?>">
                <i class="bi bi-grid-1x2"></i><span>Panel de control</span>
            </a>
            <a class="sidebar-link <?= e(nav_active('tiendas', $activeNav)) ?>" href="<?= e(url('tiendas/index.php')) ?>">
                <i class="bi bi-shop"></i><span>Tiendas</span>
            </a>
            <a class="sidebar-link <?= e(nav_active('titulos', $activeNav)) ?>" href="<?= e(url('titulos/index.php')) ?>">
                <i class="bi bi-journal-bookmark"></i><span>Títulos</span>
            </a>
            <a class="sidebar-link <?= e(nav_active('editoriales', $activeNav)) ?>" href="<?= e(url('editoriales/index.php')) ?>">
                <i class="bi bi-buildings"></i><span>Editoriales</span>
            </a>

            <a class="sidebar-link <?= e(nav_active('ventas', $activeNav)) ?>" href="<?= e(url('ventas/historial.php')) ?>">
                <i class="bi bi-receipt"></i><span>Ventas</span>
            </a>
            <a class="sidebar-link" href="<?= e(url('ventas/catalogo.php')) ?>">
                <i class="bi bi-cart3"></i><span>Tienda online</span>
            </a>

            <span class="nav-section mt-3">Accesos rápidos</span>
            <a class="sidebar-link" href="<?= e(url('tiendas/create.php')) ?>">
                <i class="bi bi-plus-square"></i><span>Nueva tienda</span>
            </a>
            <a class="sidebar-link" href="<?= e(url('titulos/create.php')) ?>">
                <i class="bi bi-plus-square"></i><span>Nuevo título</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="sidebar-status">
                <span class="status-dot"></span>
                <span>Sistema en línea</span>
            </div>
            <span class="sidebar-version"><?= e(APP_NAME) ?> v<?= e(APP_VERSION) ?></span>
        </div>
    </aside>

    <div class="app-main">
        <header class="topbar">
            <button class="btn btn-icon d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#appSidebar" aria-controls="appSidebar" aria-label="Abrir menú">
                <i class="bi bi-list"></i>
            </button>

            <div class="topbar-heading">
                <h1><?= e($pageTitle) ?></h1>
                <?php if ($pageSubtitle !== ''): ?>
                    <p><?= e($pageSubtitle) ?></p>
                <?php endif; ?>
            </div>

            <div class="topbar-actions">
                <?= $headerAction ?>
                <span class="avatar" title="Administrador">BM</span>
            </div>
        </header>

        <main class="app-content">
            <?php require ROOT_PATH . '/includes/flash.php'; ?>
