<?php

declare(strict_types=1);

/**
 * Bootstrap común para todas las páginas web.
 */

require_once __DIR__ . '/../config/config.php';
require_once ROOT_PATH . '/src/autoload.php';
require_once ROOT_PATH . '/config/helpers.php';
require_once ROOT_PATH . '/config/database.php';

use App\Support\Security;

if (PHP_SAPI !== 'cli') {
    if (session_status() === PHP_SESSION_NONE) {
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        session_name('bookmanager_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header(
        "Content-Security-Policy: default-src 'self'; "
        . "script-src 'self'; "
        . "style-src 'self' 'unsafe-inline'; "
        . "img-src 'self' data:; "
        . "font-src 'self'; "
        . "connect-src 'self'; "
        . "form-action 'self'; "
        . "base-uri 'self'; "
        . "frame-ancestors 'self'"
    );

    Security::requireCsrf();
}

/**
 * Manejador global de errores: nunca muestra credenciales ni rutas internas
 * cuando APP_DEBUG está desactivado.
 */
set_exception_handler(static function (Throwable $exception): void {
    error_log(sprintf(
        'BookManager error [%s]: %s in %s:%d',
        $exception::class,
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine()
    ));

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'Error: ' . $exception->getMessage() . PHP_EOL);
        exit(1);
    }

    http_response_code(500);
    $debug = APP_DEBUG;
    $errorDetail = $exception->getMessage();
    $errorFile = $exception->getFile();
    $errorLine = $exception->getLine();

    require ROOT_PATH . '/includes/error.php';
    exit;
});
