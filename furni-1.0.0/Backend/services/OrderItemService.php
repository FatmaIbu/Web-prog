<?php

require_once __DIR__ . '/../dao/OrderItemDao.php';
require_once __DIR__ . '/OrderService.php';

class OrderItemService
{
    private OrderItemDao $dao;
    private OrderService $orderService;

    public function __construct(
        OrderItemDao $dao,
        OrderService $orderService
    ) {
        $this->dao = $dao;
        $this->orderService = $orderService;
    }

    private function checkAccess(array $user, int $ownerId): void
    {
        if (
            $user['role'] !== 'admin' &&
            (int)$user['id'] !== $ownerId
        ) {
            throw new DomainException('Access denied');
        }
    }

    public function getAll(array $user): array
    {
        if ($user['role'] !== 'admin') {
            throw new DomainException('Access denied');
        }

        return $this->dao->getAll();
    }

    public function getByOrderId(
        int $orderId,
        array $user
    ): array {
        $order = $this->orderService->getById($orderId);

        $this->checkAccess(
            $user,
            (int)$order['user_id']
        );

        return $this->dao->getByOrderId($orderId);
    }

    public function getById(int $id, array $user): array
    {
        $item = $this->dao->getWithOrder($id);

        if (!$item) {
            throw new OutOfBoundsException(
                'Order item not found'
            );
        }

        $this->checkAccess(
            $user,
            (int)$item['user_id']
        );

        return $item;
    }
    
    private function positiveInteger($value, string $field): int
    {
        $number = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 2147483647
                ]
            ]
        );

        if (is_bool($value) || $number === false) {
            throw new InvalidArgumentException(
                "$field must be a positive integer"
            );
        }

        return $number;
    }

    public function create(
        int $orderId,
        array $data,
        array $user
    ): array {
        $productId = $this->positiveInteger(
            $data['product_id'] ?? null,
            'product_id'
        );

        $quantity = $this->positiveInteger(
            $data['quantity'] ?? null,
            'quantity'
        );

        $id = $this->dao->createItem(
            $orderId,
            $productId,
            $quantity,
            $user
        );

        return $this->getById($id, $user);
    }

    public function update(
        int $id,
        array $data,
        array $user
    ): array {
        $quantity = $this->positiveInteger(
            $data['quantity'] ?? null,
            'quantity'
        );

        $this->dao->updateItem($id, $quantity, $user);

        return $this->getById($id, $user);
    }

    public function delete(int $id, array $user): bool
    {
        return $this->dao->deleteItem($id, $user);
    }

}