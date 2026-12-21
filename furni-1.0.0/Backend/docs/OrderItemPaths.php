<?php

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'OrderItem',
    properties: [
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'order_id', type: 'integer'),
        new OA\Property(property: 'product_id', type: 'integer'),
        new OA\Property(property: 'quantity', type: 'integer', minimum: 1),
        new OA\Property(property: 'unit_price', type: 'string', example: '50.00'),
        new OA\Property(property: 'product_name', type: 'string')
    ],
    type: 'object'
)]

class OrderItemPaths
{
    #[OA\Get(
        path: '/order-items',
        summary: 'Get all order items (Admin only)',
        security: [['bearerAuth' => []]],
        tags: ['Order Items'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Order items retrieved',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(ref: '#/components/schemas/OrderItem')
                )
            ),
            new OA\Response(response: 401, description: 'Unauthorized'),
            new OA\Response(response: 403, description: 'Access denied'),
            new OA\Response(response: 500, description: 'Internal server error')
        ]
    )]
    public function getAll() {}

    #[OA\Get(
        path: '/orders/{id}/items',
        summary: 'Get items belonging to an order',
        security: [['bearerAuth' => []]],
        tags: ['Order Items'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'Order ID',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Order items retrieved',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(ref: '#/components/schemas/OrderItem')
                )
            ),
            new OA\Response(response: 401, description: 'Unauthorized'),
            new OA\Response(response: 403, description: 'Access denied'),
            new OA\Response(response: 404, description: 'Order not found'),
            new OA\Response(response: 500, description: 'Internal server error')
        ]
    )]
    public function getByOrderId() {}

    #[OA\Get(
        path: '/order-items/{id}',
        summary: 'Get an order item by ID',
        security: [['bearerAuth' => []]],
        tags: ['Order Items'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Order item retrieved',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OrderItem'
                )
            ),
            new OA\Response(response: 401, description: 'Unauthorized'),
            new OA\Response(response: 403, description: 'Access denied'),
            new OA\Response(response: 404, description: 'Order item not found'),
            new OA\Response(response: 500, description: 'Internal server error')
        ]
    )]
    public function getById() {}

    #[OA\Post(
        path: '/orders/{id}/items',
        summary: 'Add a product to a pending order',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['product_id', 'quantity'],
                properties: [
                    new OA\Property(
                        property: 'product_id',
                        type: 'integer',
                        minimum: 1,
                        example: 2
                    ),
                    new OA\Property(
                        property: 'quantity',
                        type: 'integer',
                        minimum: 1,
                        example: 1
                    )
                ],
                type: 'object'
            )
        ),
        tags: ['Order Items'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'Order ID',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 201,
                description: 'Order item created',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OrderItem'
                )
            ),
            new OA\Response(response: 400, description: 'Invalid data, duplicate product, insufficient stock or order not pending'),
            new OA\Response(response: 401, description: 'Unauthorized'),
            new OA\Response(response: 403, description: 'Access denied'),
            new OA\Response(response: 404, description: 'Order or product not found'),
            new OA\Response(response: 500, description: 'Internal server error')
        ]
    )]
    public function create() {}

    #[OA\Put(
        path: '/order-items/{id}',
        summary: 'Update order item quantity',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['quantity'],
                properties: [
                    new OA\Property(
                        property: 'quantity',
                        type: 'integer',
                        minimum: 1,
                        example: 3
                    )
                ],
                type: 'object'
            )
        ),
        tags: ['Order Items'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Order item updated',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/OrderItem'
                )
            ),
            new OA\Response(response: 400, description: 'Invalid quantity, insufficient stock or order not pending'),
            new OA\Response(response: 401, description: 'Unauthorized'),
            new OA\Response(response: 403, description: 'Access denied'),
            new OA\Response(response: 404, description: 'Order item not found'),
            new OA\Response(response: 500, description: 'Internal server error')
        ]
    )]
    public function update() {}

    #[OA\Delete(
        path: '/order-items/{id}',
        summary: 'Delete an item from a pending order',
        security: [['bearerAuth' => []]],
        tags: ['Order Items'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(response: 200, description: 'Order item deleted'),
            new OA\Response(response: 400, description: 'Cannot delete the last item or order not pending'),
            new OA\Response(response: 401, description: 'Unauthorized'),
            new OA\Response(response: 403, description: 'Access denied'),
            new OA\Response(response: 404, description: 'Order item not found'),
            new OA\Response(response: 500, description: 'Internal server error')
        ]
    )]
    public function delete() {}
}