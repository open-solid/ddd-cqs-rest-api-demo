<?php

namespace Api\Presentation\Product;

use Api\Presentation\Common\Page;
use OpenApi\Attributes\Response;
use OpenSolid\Core\Application\Query\Bus\QueryBus;
use OpenSolid\OpenApiBundle\Attribute\Query;
use OpenSolid\OpenApiBundle\Model\PaginatorInterface;
use OpenSolid\OpenApiBundle\Routing\Attribute\GetCollection;
use Symfony\Component\HttpKernel\Attribute\AsController;

/**
 * The list of the products, in pages. The order is by name. The query parameters filter the
 * list by a part of the name and by the currency of the price.
 */
#[AsController]
final readonly class GetProductsEndpoint
{
    public function __construct(
        private QueryBus $queryBus,
    ) {
    }

    /**
     * @return PaginatorInterface<ProductResponse>
     */
    #[GetCollection(
        '/products',
        summary: 'List the products',
        tags: ['Products'],
        responses: [new Response(response: 422, description: 'A query parameter is not valid')],
        name: 'api_products',
    )]
    public function __invoke(
        #[Query(validationFailedStatusCode: 422)] GetProductsParams $params = new GetProductsParams(),
    ): PaginatorInterface {
        return new Page($this->queryBus->ask($params->toQuery()), ProductResponse::fromListItem(...));
    }
}
