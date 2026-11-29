<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Modelo de editoriales (publicadores).
 */
final class Publicador extends Model
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $stmt = $this->db->query('SELECT * FROM publicadores ORDER BY nombre_pub ASC');

        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM publicadores WHERE id_pub = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $publicador = $stmt->fetch();

        return $publicador === false ? null : $publicador;
    }

    public function exists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM publicadores WHERE id_pub = :id');
        $stmt->execute([':id' => $id]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM publicadores')->fetchColumn();
    }

    /**
     * Editoriales con cantidad de títulos, para el panel.
     *
     * @return array<int, array<string, mixed>>
     */
    public function withTitleCounts(int $limit = 5): array
    {
        $limit = max(1, min($limit, 200));
        $stmt = $this->db->prepare(
            'SELECT p.id_pub, p.nombre_pub, COUNT(t.id_titulo) AS total_titulos
             FROM publicadores p
             LEFT JOIN titulos t ON t.id_pub = p.id_pub
             GROUP BY p.id_pub, p.nombre_pub
             ORDER BY total_titulos DESC, p.nombre_pub ASC
             LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
