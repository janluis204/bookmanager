<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * Base común para los modelos. Recibe una conexión PDO reutilizable.
 */
abstract class Model
{
    protected PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? \db();
    }
}
