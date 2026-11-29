<?php

declare(strict_types=1);

namespace App\Models;

use PDO;
use Throwable;
use InvalidArgumentException;

/**
 * Modelo de ventas.
 *
 * Registra ventas aprobadas y descuenta el inventario
 * dentro de una única transacción.
 */
final class Venta extends Model
{
    /**
     * Registra una venta aprobada.
     *
     * El carrito debe tener esta estructura:
     * [id_titulo => cantidad]
     *
     * @param array<int, int> $cart
     * @param array{nombre: string, email: string, telefono?: ?string} $customer
     */
    public function createApproved(array $cart, array $customer): int
    {
        if ($cart === []) {
            throw new InvalidArgumentException('El carrito está vacío.');
        }

        $nombre = trim($customer['nombre'] ?? '');
        $email = trim($customer['email'] ?? '');
        $telefono = trim($customer['telefono'] ?? '');

        if ($nombre === '') {
            throw new InvalidArgumentException('El nombre del cliente es obligatorio.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('El correo electrónico no es válido.');
        }

        // Normalizar y ordenar los productos para bloquearlos en orden.
        $items = [];

        foreach ($cart as $id => $quantity) {
            $id = filter_var($id, FILTER_VALIDATE_INT);
            $quantity = filter_var($quantity, FILTER_VALIDATE_INT);

            if ($id === false || $id < 1 || $quantity === false || $quantity < 1) {
                throw new InvalidArgumentException('Hay productos o cantidades inválidas en el carrito.');
            }

            $items[$id] = ($items[$id] ?? 0) + $quantity;
        }

        ksort($items, SORT_NUMERIC);

        $this->db->beginTransaction();

        try {
            $products = [];
            $totalCents = 0;

            // Bloquear cada título mientras se verifica el inventario.
            $select = $this->db->prepare(
                'SELECT id_titulo, titulo, autor, precio, stock
                 FROM titulos
                 WHERE id_titulo = :id
                 FOR UPDATE'
            );

            foreach ($items as $id => $quantity) {
                $select->execute([':id' => $id]);
                $product = $select->fetch();

                if ($product === false) {
                    throw new InvalidArgumentException('Uno de los títulos ya no está disponible.');
                }

                if ((int) $product['stock'] < $quantity) {
                    throw new InvalidArgumentException(
                        'Stock insuficiente para: ' . $product['titulo']
                    );
                }

                $priceCents = (int) round((float) $product['precio'] * 100);
                $subtotalCents = $priceCents * $quantity;
                $totalCents += $subtotalCents;

                $products[] = [
                    'id' => (int) $product['id_titulo'],
                    'titulo' => $product['titulo'],
                    'autor' => $product['autor'],
                    'precio' => number_format($priceCents / 100, 2, '.', ''),
                    'cantidad' => $quantity,
                    'subtotal' => number_format($subtotalCents / 100, 2, '.', ''),
                ];
            }

            if ($totalCents <= 0) {
                throw new InvalidArgumentException('El total de la venta debe ser mayor que cero.');
            }

            $reference = 'BM-' . strtoupper(bin2hex(random_bytes(6)));

            // Registrar la venta.
            $sale = $this->db->prepare(
                'INSERT INTO ventas (
                    referencia_pago,
                    cliente_nombre,
                    cliente_email,
                    cliente_telefono,
                    total,
                    metodo_pago,
                    estado
                ) VALUES (
                    :referencia,
                    :nombre,
                    :email,
                    :telefono,
                    :total,
                    :metodo,
                    :estado
                )'
            );

            $sale->execute([
                ':referencia' => $reference,
                ':nombre' => $nombre,
                ':email' => $email,
                ':telefono' => $telefono !== '' ? $telefono : null,
                ':total' => number_format($totalCents / 100, 2, '.', ''),
                ':metodo' => 'simulado',
                ':estado' => 'aprobada',
            ]);

            $saleId = (int) $this->db->lastInsertId();

            $detail = $this->db->prepare(
                'INSERT INTO detalle_ventas (
                    id_venta,
                    id_titulo,
                    titulo,
                    autor,
                    precio,
                    cantidad,
                    subtotal
                ) VALUES (
                    :venta,
                    :titulo_id,
                    :titulo,
                    :autor,
                    :precio,
                    :cantidad,
                    :subtotal
                )'
            );

            $updateStock = $this->db->prepare(
                'UPDATE titulos
                 SET stock = stock - :cantidad_restar
                 WHERE id_titulo = :id
                   AND stock >= :cantidad_minima'
            );

            foreach ($products as $product) {
                $detail->execute([
                    ':venta' => $saleId,
                    ':titulo_id' => $product['id'],
                    ':titulo' => $product['titulo'],
                    ':autor' => $product['autor'],
                    ':precio' => $product['precio'],
                    ':cantidad' => $product['cantidad'],
                    ':subtotal' => $product['subtotal'],
                ]);

                // CORREGIDO: se pasan exactamente los 3 placeholders del SQL.
                $updateStock->execute([
                    ':cantidad_restar' => $product['cantidad'],
                    ':id' => $product['id'],
                    ':cantidad_minima' => $product['cantidad'],
                ]);

                if ($updateStock->rowCount() !== 1) {
                    throw new InvalidArgumentException(
                        'No se pudo actualizar el inventario de: ' . $product['titulo']
                    );
                }
            }

            $this->db->commit();

            return $saleId;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * Consulta una venta por su identificador.
     *
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT *
             FROM ventas
             WHERE id_venta = :id
             LIMIT 1'
        );

        $stmt->execute([':id' => $id]);
        $sale = $stmt->fetch();

        if ($sale === false) {
            return null;
        }

        $sale['items'] = $this->details($id);

        return $sale;
    }

    /**
     * Consulta los productos de una venta.
     *
     * @return array<int, array<string, mixed>>
     */
    public function details(int $saleId): array
    {
        $stmt = $this->db->prepare(
            'SELECT *
             FROM detalle_ventas
             WHERE id_venta = :id
             ORDER BY id_detalle ASC'
        );

        $stmt->execute([':id' => $saleId]);

        return $stmt->fetchAll();
    }

    /**
     * Historial paginado de ventas.
     *
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, pages: int, per_page: int}
     */
    public function paginate(int $page = 1, int $perPage = 10): array
    {
        $perPage = max(1, min($perPage, 50));

        $total = (int) $this->db
            ->query('SELECT COUNT(*) FROM ventas')
            ->fetchColumn();

        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;

        $stmt = $this->db->prepare(
            'SELECT v.*,
                    COUNT(d.id_detalle) AS productos
             FROM ventas v
             LEFT JOIN detalle_ventas d ON d.id_venta = v.id_venta
             GROUP BY v.id_venta
             ORDER BY v.created_at DESC, v.id_venta DESC
             LIMIT :limit OFFSET :offset'
        );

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
}