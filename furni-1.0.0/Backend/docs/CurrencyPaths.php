<?php

use OpenApi\Attributes as OA;

class CurrencyPaths
{
    #[OA\Get(
        path: '/currency',
        summary: 'Get currency exchange rate',
        description: 'Retrieves exchange rates using the external ExchangeRate-API service.',
        tags: ['Currency'],
        parameters: [
            new OA\Parameter(
                name: 'from',
                description: 'Base currency code',
                in: 'query',
                required: false,
                schema: new OA\Schema(
                    type: 'string',
                    default: 'USD',
                    example: 'USD'
                )
            ),
            new OA\Parameter(
                name: 'to',
                description: 'Target currency code',
                in: 'query',
                required: false,
                schema: new OA\Schema(
                    type: 'string',
                    default: 'BAM',
                    example: 'BAM'
                )
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Exchange rate retrieved successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(
                            property: 'from',
                            type: 'string',
                            example: 'USD'
                        ),
                        new OA\Property(
                            property: 'to',
                            type: 'string',
                            example: 'BAM'
                        ),
                        new OA\Property(
                            property: 'rate',
                            type: 'number',
                            example: 1.7846
                        ),
                        new OA\Property(
                            property: 'last_updated',
                            type: 'string',
                            example: 'Wed, 25 Nov 2026 00:00:01 +0000'
                        )
                    ]
                )
            ),
            new OA\Response(
                response: 400,
                description: 'Invalid or unsupported currency code'
            ),
            new OA\Response(
                response: 503,
                description: 'External currency service unavailable'
            ),
            new OA\Response(
                response: 500,
                description: 'Internal server error'
            )
        ]
    )]
    public function getExchangeRate()
    {
    }
}
