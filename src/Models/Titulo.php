<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * Modelo de títulos con su editorial asociada.
 */
final class Titulo extends Model
{
    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, pages: int, per_page: int}
     */
    public function paginate(
        string $search = '',
        ?int $idPub = null,
        string $sort = 'titulo',
        string $direction = 'asc',
        int $page = 1,
        int $perPage = 8
    ): array {
        $search = trim($search);
        $perPage = max(1, min($perPage, 50));
        $total = $this->countFiltered($search, $idPub);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;

        $sorts = [
            'titulo' => 't.titulo',
            'autor' => 't.autor',
            'precio' => 't.precio',
            'stock' => 't.stock',
            'editorial' => 'p.nombre_pub',
            'reciente' => 't.created_at',
        ];

        $orderBy = $sorts[$sort] ?? $sorts['titulo'];
        $orderDirection = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';

        $sql = 'SELECT t.*, p.nombre_pub
                FROM titulos t
                INNER JOIN publicadores p ON p.id_pub = t.id_pub';
        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = '(t.titulo LIKE :search_titulo
                         OR t.autor LIKE :search_autor
                         OR p.nombre_pub LIKE :search_editorial)';
            $term = '%' . $search . '%';
            $params[':search_titulo'] = $term;
            $params[':search_autor'] = $term;
            $params[':search_editorial'] = $term;
        }

        if ($idPub !== null && $idPub > 0) {
            $where[] = 't.id_pub = :id_pub';
            $params[':id_pub'] = $idPub;
        }

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY ' . $orderBy . ' ' . $orderDirection . ', t.id_titulo ASC';
        $sql .= ' LIMIT :limit OFFSET :offset';

        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue(
                $key,
                $value,
                is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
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

    public function countFiltered(string $search = '', ?int $idPub = null): int
    {
        $search = trim($search);
        $sql = 'SELECT COUNT(*)
                FROM titulos t
                INNER JOIN publicadores p ON p.id_pub = t.id_pub';
        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = '(t.titulo LIKE :search_titulo
                         OR t.autor LIKE :search_autor
                         OR p.nombre_pub LIKE :search_editorial)';
            $term = '%' . $search . '%';
            $params[':search_titulo'] = $term;
            $params[':search_autor'] = $term;
            $params[':search_editorial'] = $term;
        }

        if ($idPub !== null && $idPub > 0) {
            $where[] = 't.id_pub = :id_pub';
            $params[':id_pub'] = $idPub;
        }

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM titulos')->fetchColumn();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT t.*, p.nombre_pub
             FROM titulos t
             INNER JOIN publicadores p ON p.id_pub = t.id_pub
             WHERE t.id_titulo = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $titulo = $stmt->fetch();

        return $titulo === false ? null : $titulo;
    }

    /**
     * @param array{titulo: string, autor: string, id_pub: int, precio: float, stock: int} $data
     */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO titulos (titulo, autor, id_pub, precio, stock)
             VALUES (:titulo, :autor, :id_pub, :precio, :stock)'
        );
        $stmt->execute([
            ':titulo' => $data['titulo'],
            ':autor' => $data['autor'],
            ':id_pub' => $data['id_pub'],
            ':precio' => $data['precio'],
            ':stock' => $data['stock'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array{titulo: string, autor: string, id_pub: int, precio: float, stock: int} $data
     */
    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE titulos
             SET titulo = :titulo,
                 autor = :autor,
                 id_pub = :id_pub,
                 precio = :precio,
                 stock = :stock
             WHERE id_titulo = :id'
        );

        return $stmt->execute([
            ':titulo' => $data['titulo'],
            ':autor' => $data['autor'],
            ':id_pub' => $data['id_pub'],
            ':precio' => $data['precio'],
            ':stock' => $data['stock'],
            ':id' => $id,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM titulos WHERE id_titulo = :id');

        return $stmt->execute([':id' => $id]);
    }

    public function totalStock(): int
    {
        return (int) $this->db->query('SELECT COALESCE(SUM(stock), 0) FROM titulos')->fetchColumn();
    }

    public function inventoryValue(): float
    {
        return (float) $this->db->query(
            'SELECT COALESCE(SUM(precio * stock), 0) FROM titulos'
        )->fetchColumn();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recent(int $limit = 5): array
    {
        $limit = max(1, min($limit, 20));
        $stmt = $this->db->prepare(
            'SELECT t.*, p.nombre_pub
             FROM titulos t
             INNER JOIN publicadores p ON p.id_pub = t.id_pub
             ORDER BY t.created_at DESC, t.id_titulo DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function lowStock(int $threshold = 5, int $limit = 5): array
    {
        $threshold = max(0, $threshold);
        $limit = max(1, min($limit, 20));
        $stmt = $this->db->prepare(
            'SELECT t.*, p.nombre_pub
             FROM titulos t
             INNER JOIN publicadores p ON p.id_pub = t.id_pub
             WHERE t.stock <= :threshold
             ORDER BY t.stock ASC, t.titulo ASC
             LIMIT :limit'
        );
        $stmt->bindValue(':threshold', $threshold, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
