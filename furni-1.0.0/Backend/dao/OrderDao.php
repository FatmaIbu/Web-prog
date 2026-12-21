<?php

require_once __DIR__ . '/BaseDao.php';

class OrderDAO extends BaseDAO {

    public function __construct() {
        parent::__construct('orders');
    }

    // CREATE - Add a new order
    public function create($data) {
        $sql = "INSERT INTO orders
                (user_id, total_amount, status)
                VALUES
                (:user_id, :total_amount, :status)";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            'user_id' => $data['user_id'],
            'total_amount' => $data['total_amount'],
            'status' => $data['status'] ?? 'pending'
        ]);

        return (int) $this->conn->lastInsertId();
    }

    // READ - getAll() and getById()
    // Inherited from BaseDAO
    public function getByUserId(int $userId): array
    {
        $stmt = $this->conn->prepare(
            "SELECT id, user_id, total_amount, status, created_at
            FROM orders
            WHERE user_id = :user_id
            ORDER BY created_at DESC, id DESC"
        );

        $stmt->execute([
            'user_id' => $userId
        ]);

        return $stmt->fetchAll();
    }

    // UPDATE - Edit an order


    public function update($id, $data)
    {
        $newStatus = $data['status'] ?? null;

        $this->conn->beginTransaction();

        try {
            $order = $this->lockOrder((int)$id);
            $oldStatus = $order['status'];

            if ($oldStatus === $newStatus) {
                $this->conn->commit();
                return true;
            }

            $transitions = [
                'pending' => ['processing', 'cancelled'],
                'processing' => ['shipped', 'cancelled'],
                'shipped' => ['delivered'],
                'delivered' => ['completed'],
                'completed' => [],
                'cancelled' => []
            ];

            if (!in_array(
                $newStatus,
                $transitions[$oldStatus] ?? [],
                true
            )) {
                throw new InvalidArgumentException(
                    "Invalid order status transition"
                );
            }

            if ($newStatus === 'cancelled') {
                $this->restoreStock((int)$id);
            }

            $stmt = $this->conn->prepare(
                "UPDATE orders SET status = :status
                WHERE id = :id"
            );

            $stmt->execute([
                'status' => $newStatus,
                'id' => $id
            ]);

            $this->conn->commit();

            return true;

        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $e;
        }
    }


    // DELETE - Inherited from BaseDAO

/**
 * Create an order and its items in one transaction.
 *
 * Product prices are retrieved from the database.
 */
    public function createWithItems(int $userId, array $items): int
    {
        if ($userId <= 0 || empty($items)) {
            throw new InvalidArgumentException(
                "Valid user ID and order items are required"
            );
        }

        $this->conn->beginTransaction();

        try {
            $totalCents = 0;
            $orderItems = [];

            $productStmt = $this->conn->prepare(
                "SELECT id, price, stock
                FROM products
                WHERE id = :id
                FOR UPDATE"
            );


    foreach ($items as $item) {
        if (!is_array($item)) {
            throw new InvalidArgumentException(
                "Invalid order item"
            );
        }

        $options = [
            'options' => [
                'min_range' => 1,
                'max_range' => 2147483647
            ]
        ];

        $productId = filter_var(
            $item['product_id'] ?? null,
            FILTER_VALIDATE_INT,
            $options
        );

        $quantity = filter_var(
            $item['quantity'] ?? null,
            FILTER_VALIDATE_INT,
            $options
        );

        if (
            $productId === false ||
            $quantity === false ||
            is_bool($item['product_id'] ?? null) ||
            is_bool($item['quantity'] ?? null)
        ) {
            throw new InvalidArgumentException(
                "Invalid product ID or quantity"
            );
        }

        $orderItems[] = [
            'product_id' => $productId,
            'quantity' => $quantity
        ];
    }


            // Reject duplicate products rather than overselling stock.
            $quantities = [];
            foreach ($orderItems as $item) {
                $id = $item['product_id'];
                if (isset($quantities[$id])) {
                    throw new InvalidArgumentException(
                        "Duplicate product IDs are not allowed"
                    );
                }
                $quantities[$id] = $item['quantity'];
            }

            // Lock and check all products in a consistent order.
            ksort($quantities);

            $totalCents = 0;
            $validatedItems = [];

            foreach ($quantities as $productId => $quantity) {
                $productStmt->execute(['id' => $productId]);
                $product = $productStmt->fetch();
                $productStmt->closeCursor();

                if (!$product || (int)$product['stock'] < $quantity) {
                    throw new InvalidArgumentException(
                        "Product unavailable or insufficient stock: $productId"
                    );
                }

                $price = (string)$product['price'];
                if (!preg_match('/^\d+\.\d{2}$/', $price)) {
                    throw new RuntimeException("Invalid stored product price");
                }

                [$whole, $fraction] = explode('.', $price);
                $unitCents = ((int)$whole * 100) + (int)$fraction;
                $totalCents += $unitCents * $quantity;

                if ($totalCents > 9999999999) {
                    throw new InvalidArgumentException("Order total is too large");
                }

                $validatedItems[] = [
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'unit_price' => $price
                ];
            }

            $total = sprintf(
                '%d.%02d',
                intdiv($totalCents, 100),
                $totalCents % 100
            );

            $orderStmt = $this->conn->prepare(
                "INSERT INTO orders (user_id, total_amount, status)
                VALUES (:user_id, :total_amount, 'pending')"
            );

            $orderStmt->execute([
                'user_id' => $userId,
                'total_amount' => $total
            ]);

            $orderId = (int)$this->conn->lastInsertId();

            $itemStmt = $this->conn->prepare(
                "INSERT INTO order_items
                (order_id, product_id, quantity, unit_price)
                VALUES (:order_id, :product_id, :quantity, :unit_price)"
            );


            $stockStmt = $this->conn->prepare(
                "UPDATE products
                SET stock = stock - :subtract_quantity
                WHERE id = :product_id
                AND stock >= :check_quantity"
            );


            foreach ($validatedItems as $item) {
                $itemStmt->execute([
                    'order_id' => $orderId,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price']
                ]);


                $stockStmt->execute([
                    'subtract_quantity' => $item['quantity'],
                    'product_id' => $item['product_id'],
                    'check_quantity' => $item['quantity']
                ]);


                if ($stockStmt->rowCount() !== 1) {
                    throw new RuntimeException("Unable to reserve product stock");
                }
            }

            $this->conn->commit();

            return $orderId;

        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $e;
        }
    }

    private function lockOrder(int $id): array
    {
        $stmt = $this->conn->prepare(
            "SELECT * FROM orders
            WHERE id = :id FOR UPDATE"
        );

        $stmt->execute(['id' => $id]);

        $order = $stmt->fetch();

        if (!$order) {
            throw new OutOfBoundsException('Order not found');
        }

        return $order;
    }

    private function restoreStock(int $orderId): void
    {
        $stmt = $this->conn->prepare(
            "SELECT product_id, quantity
            FROM order_items
            WHERE order_id = :order_id
            ORDER BY product_id, id
            FOR UPDATE"
        );

        $stmt->execute(['order_id' => $orderId]);

        $items = $stmt->fetchAll();

        $stockStmt = $this->conn->prepare(
            "UPDATE products
            SET stock = stock + :quantity
            WHERE id = :product_id"
        );

        foreach ($items as $item) {
            $stockStmt->execute([
                'quantity' => $item['quantity'],
                'product_id' => $item['product_id']
            ]);

            if ($stockStmt->rowCount() !== 1) {
                throw new RuntimeException(
                    'Unable to restore product stock'
                );
            }
        }
    }

    public function delete(int $id): bool
    {
        $this->conn->beginTransaction();

        try {
            $order = $this->lockOrder($id);

            if (in_array(
                $order['status'],
                ['pending', 'processing'],
                true
            )) {
                $this->restoreStock($id);
            }

            $stmt = $this->conn->prepare(
                "DELETE FROM orders WHERE id = :id"
            );

            $stmt->execute(['id' => $id]);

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
