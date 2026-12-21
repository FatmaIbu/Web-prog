<?php

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CategoryInput',
    type: 'object',
    required: ['name'],
    properties: [
        new OA\Property(
            property: 'name',
            type: 'string',
            minLength: 1,
            example: 'Chairs'
        ),
        new OA\Property(
            property: 'description',
            type: ['string', 'null'],
            example: 'Modern and comfortable chairs'
        )
    ]
)]
#[OA\Schema(
    schema: 'CategoryUpdate',
    type: 'object',
    minProperties: 1,
    properties: [
        new OA\Property(
            property: 'name',
            type: 'string',
            minLength: 1,
            example: 'Modern Chairs'
        ),
        new OA\Property(
            property: 'description',
            type: ['string', 'null'],
            example: 'Updated chair collection'
        )
    ]
)]
#[OA\Schema(
    schema: 'Category',
    allOf: [
        new OA\Schema(
            ref: '#/components/schemas/CategoryInput'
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
class CategoryPaths
{
    // GET ALL CATEGORIES
    #[OA\Get(
        path: '/categories',
        summary: 'Get all furniture categories',
        tags: ['Categories'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Categories retrieved successfully',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(
                        ref: '#/components/schemas/Category'
                    )
                )
            ),
            new OA\Response(
                response: 500,
                description: 'Internal server error'
            )
        ]
    )]
    public function getCategories(): void
    {
    }

    // GET CATEGORY BY ID
    #[OA\Get(
        path: '/categories/{id}',
        summary: 'Get category by ID',
        tags: ['Categories'],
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
                description: 'Category retrieved successfully',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Category'
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Category not found'
            ),
            new OA\Response(
                response: 500,
                description: 'Internal server error'
            )
        ]
    )]
    public function getCategoryById(): void
    {
    }

    // CREATE CATEGORY
    #[OA\Post(
        path: '/categories',
        summary: 'Create a new category',
        tags: ['Categories'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                ref: '#/components/schemas/CategoryInput'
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
                description: 'Category created successfully',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Category'
                )
            ),
            new OA\Response(
                response: 400,
                description: 'Invalid category data'
            ),
            new OA\Response(
                response: 500,
                description: 'Internal server error'
            )
        ]
    )]
    public function createCategory(): void
    {
    }

    // UPDATE CATEGORY
    #[OA\Put(
        path: '/categories/{id}',
        summary: 'Update an existing category',
        tags: ['Categories'],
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
                ref: '#/components/schemas/CategoryUpdate'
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
                description: 'Category updated successfully',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/Category'
                )
            ),
            new OA\Response(
                response: 400,
                description: 'Invalid category data or no valid fields to update'
            ),
            new OA\Response(
                response: 404,
                description: 'Category not found'
            ),
            new OA\Response(
                response: 500,
                description: 'Internal server error'
            )
        ]
    )]
    public function updateCategory(): void
    {
    }

    // DELETE CATEGORY
    #[OA\Delete(
        path: '/categories/{id}',
        summary: 'Delete a category',
        tags: ['Categories'],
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
                description: 'Category deleted successfully',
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
                            example: 'Category deleted successfully'
                        )
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Category not found'
            ),
            new OA\Response(
                response: 500,
                description: 'Internal server error'
            )
        ]
    )]
    public function deleteCategory(): void
    {
    }
}