<?php

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'User',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 7),
        new OA\Property(property: 'full_name', type: 'string', example: 'Test Customer'),
        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'customer@furniera.test'),
        new OA\Property(property: 'role', type: 'string', enum: ['customer', 'admin']),
        new OA\Property(property: 'created_at', type: 'string', example: '2026-12-08 13:12:15')
    ]
)]
#[OA\Schema(
    schema: 'UserInput',
    type: 'object',
    required: ['full_name', 'email', 'password'],
    properties: [
        new OA\Property(property: 'full_name', type: 'string', example: 'Test Customer'),
        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'customer@furniera.test'),
        new OA\Property(property: 'password', type: 'string', format: 'password', minLength: 8, writeOnly: true)
    ]
)]
#[OA\Schema(
    schema: 'UserUpdate',
    type: 'object',
    minProperties: 1,
    properties: [
        new OA\Property(property: 'full_name', type: 'string', example: 'Updated Customer'),
        new OA\Property(property: 'email', type: 'string', format: 'email')
    ]
)]
class UserPaths
{
    #[OA\Get(
        path: '/users',
        summary: 'Get all users',
        description: 'Administrator access only.',
        tags: ['Users'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Users retrieved successfully',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(ref: '#/components/schemas/User')
                )
            ),
            new OA\Response(response: 401, description: 'Unauthorized'),
            new OA\Response(response: 403, description: 'Access denied'),
            new OA\Response(response: 500, description: 'Internal server error')
        ]
    )]
    public function getUsers(): void
    {
    }

    #[OA\Get(
        path: '/users/{id}',
        summary: 'Get user by ID',
        description: 'Accessible by the administrator or account owner.',
        tags: ['Users'],
        security: [['bearerAuth' => []]],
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
                description: 'User retrieved successfully',
                content: new OA\JsonContent(ref: '#/components/schemas/User')
            ),
            new OA\Response(response: 401, description: 'Unauthorized'),
            new OA\Response(response: 403, description: 'Access denied'),
            new OA\Response(response: 404, description: 'User not found'),
            new OA\Response(response: 500, description: 'Internal server error')
        ]
    )]
    public function getUserById(): void
    {
    }

    #[OA\Post(
        path: '/users',
        summary: 'Create a new customer',
        description: 'Administrator access only. New accounts receive the customer role.',
        tags: ['Users'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/UserInput')
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'User created successfully',
                content: new OA\JsonContent(ref: '#/components/schemas/User')
            ),
            new OA\Response(response: 400, description: 'Invalid user data'),
            new OA\Response(response: 401, description: 'Unauthorized'),
            new OA\Response(response: 403, description: 'Access denied'),
            new OA\Response(response: 500, description: 'Internal server error')
        ]
    )]
    public function createUser(): void
    {
    }

    #[OA\Put(
        path: '/users/{id}',
        summary: 'Update user information',
        description: 'Administrator or account owner. Only full name and email can be updated.',
        tags: ['Users'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/UserUpdate')
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'User updated successfully',
                content: new OA\JsonContent(ref: '#/components/schemas/User')
            ),
            new OA\Response(response: 400, description: 'Invalid update data'),
            new OA\Response(response: 401, description: 'Unauthorized'),
            new OA\Response(response: 403, description: 'Access denied'),
            new OA\Response(response: 404, description: 'User not found'),
            new OA\Response(response: 500, description: 'Internal server error')
        ]
    )]
    public function updateUser(): void
    {
    }

    #[OA\Delete(
        path: '/users/{id}',
        summary: 'Delete a user',
        description: 'Administrator only. Administrators cannot delete their own account.',
        tags: ['Users'],
        security: [['bearerAuth' => []]],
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
                description: 'User deleted successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'User deleted successfully')
                    ]
                )
            ),
            new OA\Response(response: 400, description: 'Cannot delete own admin account'),
            new OA\Response(response: 401, description: 'Unauthorized'),
            new OA\Response(response: 403, description: 'Access denied'),
            new OA\Response(response: 404, description: 'User not found'),
            new OA\Response(response: 500, description: 'Internal server error')
        ]
    )]
    public function deleteUser(): void
    {
    }
}