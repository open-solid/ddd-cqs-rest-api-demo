<?php

namespace Api\Presentation\Health;

use OpenApi\Attributes\Property;
use OpenApi\Attributes\Schema;

/**
 * The health of the API.
 */
#[Schema]
final readonly class HealthResponse
{
    /**
     * @param string $status "ok" when the API can answer a request
     */
    public function __construct(
        #[Property(example: 'ok')]
        public string $status = 'ok',
    ) {
    }
}
