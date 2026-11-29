<?php

declare(strict_types=1);

/**
 * Configuración general de BookManager.
 *
 * Las variables se leen del entorno (Docker / InfinityFree) y, si no existen,
 * desde un archivo .env local. El archivo .env nunca se versiona.
 */

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}

if (!function_exists('loadEnvFile')) {
    /**
     * Carga un archivo .env sencillo sin dependencias externas.
     * Las variables ya definidas en el entorno tienen prioridad.
     */
    function loadEnvFile(string $path): void
    {
        if (!is_readable($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (str_starts_with($line, 'export ')) {
                $line = trim(substr($line, 7));
            }

            $separator = strpos($line, '=');

            if ($separator === false) {
                continue;
            }

            $key = trim(substr($line, 0, $separator));
            $value = trim(substr($line, $separator + 1));

            if ($key === '' || !preg_match('/^[A-Z0-9_]+$/i', $key)) {
                continue;
            }

            $length = strlen($value);

            if ($length >= 2) {
                $first = $value[0];
                $last = $value[$length - 1];

                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                }
            }

            if (getenv($key) === false) {
                putenv($key . '=' . $value);
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
            }
        }
    }
}

loadEnvFile(ROOT_PATH . '/.env');

$environment = getenv('APP_ENV') ?: 'local';
$debugEnv = getenv('APP_DEBUG');

define('APP_NAME', getenv('APP_NAME') ?: 'BookManager');
define('APP_ENV', $environment);
define('APP_DEBUG', $debugEnv !== false
    ? filter_var($debugEnv, FILTER_VALIDATE_BOOLEAN)
    : $environment !== 'production');
define('APP_URL', rtrim((string) (getenv('APP_URL') ?: ''), '/'));
define('APP_TIMEZONE', getenv('APP_TIMEZONE') ?: 'America/Lima');
define('APP_CURRENCY', getenv('APP_CURRENCY') ?: 'S/');
define('APP_VERSION', '1.0.0');

date_default_timezone_set(APP_TIMEZONE);

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}
