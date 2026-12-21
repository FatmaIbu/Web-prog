<?php

use OpenApi\Attributes as OA;

class SystemPaths
{
    #[OA\Get(
        path: '/',
        summary: 'Check FurniEra API availability',
        tags: ['System'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'API is running',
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
                            example: 'Welcome to FurniEra API'
                        ),
                        new OA\Property(
                            property: 'milestone',
                            type: 'integer',
                            example: 3
                        )
                    ]
                )
            )
        ]
    )]
    public function getApiStatus(): void {}
}