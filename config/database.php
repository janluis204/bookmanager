<?php

declare(strict_types=1);

/**
 * Conexión PDO reutilizable a MySQL.
 *
 * Las credenciales se leen del entorno para no almacenarlas en el código.
 * En producción (InfinityFree) se configuran en el archivo .env.
 */
class Database
{
    private static ?PDO $connection = null;

    private string $host;
    private string $dbName;
    private string $username;
    private string $password;
    private int $port;

    public function __construct()
    {
        $this->host = getenv('DB_HOST') ?: 'localhost';
        $this->dbName = getenv('DB_NAME') ?: 'dblibreria';
        $this->username = getenv('DB_USER') ?: 'root';
        $this->password = getenv('DB_PASS') ?: '';
        $this->port = (int) (getenv('DB_PORT') ?: 3306);
    }

    public function getConnection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        try {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $this->host,
                $this->port,
                $this->dbName
            );

            self::$connection = new PDO(
                $dsn,
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_STRINGIFY_FETCHES => false,
                ]
            );

            return self::$connection;
        } catch (PDOException $e) {
            error_log('BookManager DB error: ' . $e->getMessage());

            throw new RuntimeException(
                'No se pudo conectar con la base de datos.',
                0,
                $e
            );
        }
    }

    /**
     * Cierra la conexión compartida (útil en pruebas).
     */
    public static function reset(): void
    {
        self::$connection = null;
    }
}
