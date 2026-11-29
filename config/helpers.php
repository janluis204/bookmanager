<?php

declare(strict_types=1);

use App\Support\Security;

/**
 * Escapa texto para que sea seguro imprimirlo en HTML (protección XSS).
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Construye una URL absoluta a partir de APP_URL. Si APP_URL está vacío,
 * devuelve una ruta desde la raíz del dominio.
 */
function url(string $path = ''): string
{
    $path = ltrim($path, '/');

    if (APP_URL !== '') {
        return $path === '' ? APP_URL . '/' : APP_URL . '/' . $path;
    }

    return '/' . $path;
}

/**
 * URL de un recurso estático.
 */
function asset(string $path): string
{
    return url($path);
}

/**
 * Redirección interna con código HTTP configurable.
 */
function redirect(string $path, int $status = 302): never
{
    header('Location: ' . url($path), true, $status);
    exit;
}

/**
 * Guarda un mensaje flash para el siguiente request.
 */
function flash(string $type, string $message): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    $_SESSION['flash_messages'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * Recupera y elimina los mensajes flash de la sesión.
 *
 * @return array<int, array{type: string, message: string}>
 */
function get_flashes(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['flash_messages'])) {
        return [];
    }

    $messages = $_SESSION['flash_messages'];
    unset($_SESSION['flash_messages']);

    return is_array($messages) ? $messages : [];
}

/**
 * Token CSRF listo para insertar dentro de un formulario.
 */
function csrf_field(): string
{
    return Security::csrfField();
}

/**
 * Formatea un monto con la moneda configurada.
 */
function format_money(float|int|string $amount): string
{
    return APP_CURRENCY . ' ' . number_format((float) $amount, 2, '.', ',');
}

/**
 * Formatea una cantidad entera.
 */
function format_number(int|float|string $number): string
{
    return number_format((float) $number, 0, '.', ',');
}

/**
 * Fecha legible en español.
 */
function format_date(?string $date, bool $withTime = false): string
{
    if ($date === null || $date === '') {
        return '—';
    }

    $timestamp = strtotime($date);

    if ($timestamp === false) {
        return '—';
    }

    $months = [
        1 => 'enero',
        2 => 'febrero',
        3 => 'marzo',
        4 => 'abril',
        5 => 'mayo',
        6 => 'junio',
        7 => 'julio',
        8 => 'agosto',
        9 => 'septiembre',
        10 => 'octubre',
        11 => 'noviembre',
        12 => 'diciembre',
    ];

    $formatted = date('j', $timestamp) . ' de ' . $months[(int) date('n', $timestamp)] . ' de ' . date('Y', $timestamp);

    if ($withTime) {
        $formatted .= ', ' . date('H:i', $timestamp);
    }

    return $formatted;
}

/**
 * Devuelve "active" cuando la sección coincide con la navegación actual.
 */
function nav_active(string $section, string $current): string
{
    return $section === $current ? 'active' : '';
}

/**
 * Genera la URL de una página conservando los filtros actuales.
 *
 * @param array<string, scalar|null> $query
 */
function page_url(string $path, array $query, int $page): string
{
    $query = array_filter(
        $query,
        static fn (mixed $value): bool => $value !== null && $value !== ''
    );

    if ($page > 1) {
        $query['page'] = $page;
    } else {
        unset($query['page']);
    }

    $url = url($path);

    return $query === [] ? $url : $url . '?' . http_build_query($query);
}

/**
 * Recorta un texto de forma segura para mostrarlo en tablas.
 */
function truncate_text(string $text, int $length = 60): string
{
    if (mb_strlen($text) <= $length) {
        return $text;
    }

    return mb_substr($text, 0, $length - 1) . '…';
}

/**
 * Obtiene la conexión PDO compartida.
 */
function db(): PDO
{
    static $connection = null;

    if ($connection === null) {
        $database = new Database();
        $connection = $database->getConnection();
    }

    return $connection;
}

/**
 * Página de error amigable que mantiene el layout de la aplicación.
 */
function render_error_page(int $status, string $title, string $message): never
{
    http_response_code($status);

    $pageTitle = $title;
    $pageSubtitle = 'No pudimos completar la operación solicitada.';
    $activeNav = '';
    $headerAction = '';

    require ROOT_PATH . '/includes/header.php';

    echo '<div class="card border-0 shadow-sm">';
    echo '<div class="card-body p-4 p-lg-5 text-center">';
    echo '<div class="error-code mb-3">' . e((string) $status) . '</div>';
    echo '<h2 class="h4 mb-2">' . e($title) . '</h2>';
    echo '<p class="text-secondary mb-4">' . e($message) . '</p>';
    echo '<a class="btn btn-primary" href="' . e(url('index.php')) . '">';
    echo '<i class="bi bi-arrow-left me-2"></i>Volver al panel</a>';
    echo '</div></div>';

    require ROOT_PATH . '/includes/footer.php';
    exit;
}
