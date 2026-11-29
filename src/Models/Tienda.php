<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * Modelo de tiendas. Todas las consultas usan sentencias preparadas.
 */
final class Tienda extends Model
{
    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, pages: int, per_page: int}
     */
    public function paginate(string $search = '', int $page = 1, int $perPage = 8): array
    {
        $search = trim($search);
        $perPage = max(1, min($perPage, 50));
        $total = $this->countFiltered($search);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;

        $sql = 'SELECT * FROM tiendas';
        $params = [];

        if ($search !== '') {
            $sql .= ' WHERE nombre LIKE :search_nombre
                      OR direccion LIKE :search_direccion
                      OR telefono LIKE :search_telefono
                      OR email LIKE :search_email';
            $term = '%' . $search . '%';
            $params = [
                ':search_nombre' => $term,
                ':search_direccion' => $term,
                ':search_telefono' => $term,
                ':search_email' => $term,
            ];
        }

        $sql .= ' ORDER BY nombre ASC LIMIT :limit OFFSET :offset';

        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }

        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'per_page' => $perPage,
        ];
    }

    public function countFiltered(string $search = ''): int
    {
        $search = trim($search);

        if ($search === '') {
            return $this->countAll();
        }

        $term = '%' . $search . '%';
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM tiendas
             WHERE nombre LIKE :search_nombre
                OR direccion LIKE :search_direccion
                OR telefono LIKE :search_telefono
                OR email LIKE :search_email'
        );
        $stmt->execute([
            ':search_nombre' => $term,
            ':search_direccion' => $term,
            ':search_telefono' => $term,
            ':search_email' => $term,
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM tiendas')->fetchColumn();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM tiendas WHERE id_tienda = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $tienda = $stmt->fetch();

        return $tienda === false ? null : $tienda;
    }

    /**
     * @param array{nombre: string, direccion: ?string, telefono: ?string, email: ?string} $data
     */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO tiendas (nombre, direccion, telefono, email)
             VALUES (:nombre, :direccion, :telefono, :email)'
        );
        $stmt->execute([
            ':nombre' => $data['nombre'],
            ':direccion' => $data['direccion'],
            ':telefono' => $data['telefono'],
            ':email' => $data['email'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array{nombre: string, direccion: ?string, telefono: ?string, email: ?string} $data
     */
    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE tiendas
             SET nombre = :nombre,
                 direccion = :direccion,
                 telefono = :telefono,
                 email = :email
             WHERE id_tienda = :id'
        );

        return $stmt->execute([
            ':nombre' => $data['nombre'],
            ':direccion' => $data['direccion'],
            ':telefono' => $data['telefono'],
            ':email' => $data['email'],
            ':id' => $id,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM tiendas WHERE id_tienda = :id');

        return $stmt->execute([':id' => $id]);
    }
}
