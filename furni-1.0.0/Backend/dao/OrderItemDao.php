<?php

require_once __DIR__ . '/BaseDao.php';

class OrderItemDao extends BaseDAO
{
    public function __construct()
    {
        parent::__construct('order_items');
    }

    public function getByOrderId(int $orderId): array
    {
        $stmt = $this->conn->prepare(
            "SELECT oi.*, p.name AS product_name,
                    (oi.quantity * oi.unit_price) AS subtotal
             FROM order_items oi
             JOIN products p ON oi.product_id = p.id
             WHERE oi.order_id = :order_id
             ORDER BY oi.id"
        );

        $stmt->execute(['order_id' => $orderId]);

        return $stmt->fetchAll();
    }

    public function getWithOrder(int $id): array|false
    {
        $stmt = $this->conn->prepare(
            "SELECT oi.*, o.user_id,
                    o.status AS order_status,
                    p.name AS product_name
             FROM order_items oi
             JOIN orders o ON oi.order_id = o.id
             JOIN products p ON oi.product_id = p.id
             WHERE oi.id = :id"
        );

        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }
    
    private function lockOrder(int $orderId, array $user): array
    {
        $stmt = $this->conn->prepare(
            "SELECT * FROM orders WHERE id = :id FOR UPDATE"
        );
        $stmt->execute(['id' => $orderId]);
        $order = $stmt->fetch();

        if (!$order) {
            throw new OutOfBoundsException('Order not found');
        }

        if (
            $user['role'] !== 'admin' &&
            (int)$user['id'] !== (int)$order['user_id']
        ) {
            throw new DomainException('Access denied');
        }

        if ($order['status'] !== 'pending') {
            throw new InvalidArgumentException(
                'Only pending orders can be modified'
            );
        }

        return $order;
    }

    private function lockProduct(int $productId): array
    {
        $stmt = $this->conn->prepare(
            "SELECT * FROM products WHERE id = :id FOR UPDATE"
        );
        $stmt->execute(['id' => $productId]);
        $product = $stmt->fetch();

        if (!$product) {
            throw new OutOfBoundsException('Product not found');
        }

        return $product;
    }

    private function updateStock(int $productId, int $difference): void
    {
        $stmt = $this->conn->prepare(
            "UPDATE products
            SET stock = stock - :difference
            WHERE id = :id"
        );

        $stmt->execute([
            'difference' => $difference,
            'id' => $productId
        ]);
    }

    private function updateOrderTotal(int $orderId): void
    {
        $stmt = $this->conn->prepare(
            "SELECT quantity, unit_price
            FROM order_items
            WHERE order_id = :order_id
            FOR UPDATE"
        );

        $stmt->execute(['order_id' => $orderId]);

        $items = $stmt->fetchAll();
        $totalCents = 0;

        foreach ($items as $item) {
            [$whole, $fraction] = explode(
                '.',
                (string)$item['unit_price']
            );

            $unitCents = ((int)$whole * 100) + (int)$fraction;

            $totalCents += $unitCents * (int)$item['quantity'];

            if ($totalCents > 9999999999) {
                throw new InvalidArgumentException(
                    'Order total is too large'
                );
            }
        }

        $total = sprintf(
            '%d.%02d',
            intdiv($totalCents, 100),
            $totalCents % 100
        );

        $stmt = $this->conn->prepare(
            "UPDATE orders
            SET total_amount = :total
            WHERE id = :order_id"
        );

        $stmt->execute([
            'total' => $total,
            'order_id' => $orderId
        ]);
    }

    public function createItem(
        int $orderId,
        int $productId,
        int $quantity,
        array $user
    ): int {
        if ($quantity < 1) {
            throw new InvalidArgumentException(
                'Quantity must be positive'
            );
        }

        $this->conn->beginTransaction();

        try {
            $this->lockOrder($orderId, $user);
            $product = $this->lockProduct($productId);

            if ((int)$product['stock'] < $quantity) {
                throw new InvalidArgumentException(
                    'Insufficient product stock'
                );
            }

            $stmt = $this->conn->prepare(
                "SELECT id FROM order_items
                WHERE order_id = :order_id
                AND product_id = :product_id
                FOR UPDATE"
            );

            $stmt->execute([
                'order_id' => $orderId,
                'product_id' => $productId
            ]);

            if ($stmt->fetch()) {
                throw new InvalidArgumentException(
                    'Product already exists in this order'
                );
            }

            $stmt = $this->conn->prepare(
                "INSERT INTO order_items
                (order_id, product_id, quantity, unit_price)
                VALUES
                (:order_id, :product_id, :quantity, :unit_price)"
            );

            $stmt->execute([
                'order_id' => $orderId,
                'product_id' => $productId,
                'quantity' => $quantity,
                'unit_price' => $product['price']
            ]);

            $id = (int)$this->conn->lastInsertId();

            $this->updateStock($productId, $quantity);
            $this->updateOrderTotal($orderId);

            $this->conn->commit();

            return $id;

        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    private function lockItem(int $id, array $user): array
    {
        $item = $this->getById($id);

        if (!$item) {
            throw new OutOfBoundsException('Order item not found');
        }

        $this->lockOrder((int)$item['order_id'], $user);

        $stmt = $this->conn->prepare(
            "SELECT * FROM order_items
            WHERE id = :id FOR UPDATE"
        );

        $stmt->execute(['id' => $id]);
        $item = $stmt->fetch();

        if (!$item) {
            throw new OutOfBoundsException('Order item not found');
        }

        return $item;
    }

    public function updateItem(
        int $id,
        int $quantity,
        array $user
    ): bool {
        if ($quantity < 1) {
            throw new InvalidArgumentException(
                'Quantity must be positive'
            );
        }

        $this->conn->beginTransaction();

        try {
            $item = $this->lockItem($id, $user);

            $productId = (int)$item['product_id'];
            $product = $this->lockProduct($productId);

            $difference = $quantity - (int)$item['quantity'];

            if ($difference > (int)$product['stock']) {
                throw new InvalidArgumentException(
                    'Insufficient product stock'
                );
            }

            $stmt = $this->conn->prepare(
                "UPDATE order_items
                SET quantity = :quantity
                WHERE id = :id"
            );

            $stmt->execute([
                'quantity' => $quantity,
                'id' => $id
            ]);

            $this->updateStock($productId, $difference);
            $this->updateOrderTotal((int)$item['order_id']);

            $this->conn->commit();

            return true;

        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function deleteItem(int $id, array $user): bool
    {
        $this->conn->beginTransaction();

        try {
            $item = $this->lockItem($id, $user);

            $orderId = (int)$item['order_id'];
            $productId = (int)$item['product_id'];

            $stmt = $this->conn->prepare(
                "SELECT id FROM order_items
                WHERE order_id = :order_id
                FOR UPDATE"
            );

            $stmt->execute(['order_id' => $orderId]);

            $remainingItems = $stmt->fetchAll(PDO::FETCH_COLUMN);

            if (count($remainingItems) <= 1) {
                throw new InvalidArgumentException(
                    'Cannot remove the last item from an order'
                );
            }

            $this->lockProduct($productId);

            $stmt = $this->conn->prepare(
                "DELETE FROM order_items WHERE id = :id"
            );

            $stmt->execute(['id' => $id]);

            $this->updateStock(
                $productId,
                -(int)$item['quantity']
            );

            $this->updateOrderTotal($orderId);

            $this->conn->commit();

            return true;

        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

}