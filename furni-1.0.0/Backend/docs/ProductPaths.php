<?php

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ProductInput',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'category_id',
            type: 'integer',
            example: 1
        ),
        new OA\Property(
            property: 'name',
            type: 'string',
            example: 'Nordic Chair'
        ),
        new OA\Property(
            property: 'description',
            type: 'string',
            example: 'Modern wooden chair'
        ),
        new OA\Property(
            property: 'price',
            type: 'number',
            example: 50.00
        ),
        new OA\Property(
            property: 'stock',
            type: 'integer',
            example: 20
        ),
        new OA\Property(
            property: 'image_url',
            type: 'string',
            example: 'images/product-1.png'
        )
    ]
)]
#[OA\Schema(
    schema: 'Product',
    allOf: [
        new OA\Schema(
            ref: '#/components/schemas/ProductInput'
        ),
        new OA\Schema(
            type: 'object',
            properties: [
                new OA\Property(
                    property: 'id',
                    type: 'integer',
                    example: 1
                )
            ]
        )
    ]
)]
class ProductPaths
{
    // GET ALL PRODUCTS
    #[OA\Get(
        path: '/products',
        summary: 'Get all furniture products',
        tags: ['Products'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Products retrieved successfully',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(
                        ref: '#/components/schemas/Product'
                    )
                )
            ),
            new OA\Response(
                response: 500,
                description: 'Internal server error'
            )
        ]
    )]
    public function getProducts(): void
    {
    }

    // GET PRODUCT BY ID
    #[OA\Get(
        path: '/products/{id}',
        summary: 'Get product by ID',
        tags: ['Products'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(
                    type: 'integer',
                    example: 1
                )
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Product retrieved successfully',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Product'
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Product not found'
            ),
            new OA\Response(
                response: 500,
                description: 'Internal server error'
            )
        ]
    )]
    public function getProductById(): void
    {
    }

    // CREATE PRODUCT
    #[OA\Post(
        path: '/products',
        summary: 'Create a new product',
        tags: ['Products'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                ref: '#/components/schemas/ProductInput'
            )
        ),
        responses: [
            new OA\Response(
                response: 401,
                description: 'Missing or invalid JWT token'
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden - Admin access required'
            ),
            new OA\Response(
                response: 201,
                description: 'Product created successfully',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Product'
                )
            ),
            new OA\Response(
                response: 400,
                description: 'Invalid product data'
            ),
            new OA\Response(
                response: 500,
                description: 'Internal server error'
            )
        ]
    )]
    public function createProduct(): void
    {
    }

    // UPDATE PRODUCT
    #[OA\Put(
        path: '/products/{id}',
        summary: 'Update an existing product',
        tags: ['Products'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(
                    type: 'integer',
                    example: 1
                )
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                ref: '#/components/schemas/ProductInput'
            )
        ),
        responses: [
            new OA\Response(
                response: 401,
                description: 'Missing or invalid JWT token'
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden - Admin access required'
            ),
            new OA\Response(
                response: 200,
                description: 'Product updated successfully',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Product'
                )
            ),
            new OA\Response(
                response: 400,
                description: 'Invalid product data'
            ),
            new OA\Response(
                response: 404,
                description: 'Product not found'
            ),
            new OA\Response(
                response: 500,
                description: 'Internal server error'
            )
        ]
    )]
    public function updateProduct(): void
    {
    }

    // DELETE PRODUCT
    #[OA\Delete(
        path: '/products/{id}',
        summary: 'Delete a product',
        tags: ['Products'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(
                    type: 'integer',
                    example: 1
                )
            )
        ],
        responses: [
            new OA\Response(
                response: 401,
                description: 'Missing or invalid JWT token'
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden - Admin access required'
            ),
            new OA\Response(
                response: 200,
                description: 'Product deleted successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(
                            property: 'success',
                            type: 'boolean',
                            example: true
                        ),
                        new OA\Property(
                            property: 'message',
                            type: 'string',
                            example: 'Product deleted successfully'
                        )
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Product not found'
            ),
            new OA\Response(
                response: 500,
                description: 'Internal server error'
            )
        ]
    )]
    public function deleteProduct(): void
    {
    }
}