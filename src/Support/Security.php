<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Utilidades de seguridad: CSRF y cabeceras.
 */
final class Security
{
    private const SESSION_KEY = 'csrf_token';

    public static function csrfToken(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return '';
        }

        if (empty($_SESSION[self::SESSION_KEY]) || !is_string($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::SESSION_KEY];
    }

    public static function csrfField(): string
    {
        $token = self::csrfToken();

        if ($token === '') {
            return '';
        }

        return '<input type="hidden" name="_csrf" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function verifyCsrf(mixed $token): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return false;
        }

        $stored = $_SESSION[self::SESSION_KEY] ?? null;

        return is_string($token)
            && is_string($stored)
            && $stored !== ''
            && hash_equals($stored, $token);
    }

    /**
     * Verifica el token en cada petición POST. Se invoca desde el bootstrap.
     */
    public static function requireCsrf(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return;
        }

        if (!self::verifyCsrf($_POST['_csrf'] ?? null)) {
            render_error_page(
                403,
                'Sesión expirada',
                'El formulario expiró o la solicitud no es válida. Recarga la página e inténtalo nuevamente.'
            );
        }
    }
}
