<?php

namespace Api\Presentation\Health;

use OpenSolid\OpenApiBundle\Routing\Attribute\Get;

/**
 * The health check of the API: a monitor calls it to know that the API can answer a request.
 * It does not check the database.
 */
final readonly class GetHealthEndpoint
{
    #[Get('/health', summary: 'Check the health of the API', tags: ['Health'], name: 'api_health')]
    public function __invoke(): HealthResponse
    {
        return new HealthResponse();
    }
}
