<?php

namespace Api\Presentation\Product;

use App\Store\Product\Application\Product\Find\FindProduct;
use App\Store\Product\Domain\Model\ProductId;
use OpenApi\Attributes\Response;
use OpenSolid\Core\Application\Query\Bus\QueryBus;
use OpenSolid\OpenApiBundle\Attribute\Path;
use OpenSolid\OpenApiBundle\Routing\Attribute\Get;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
final readonly class GetProductEndpoint
{
    public function __construct(
        private QueryBus $queryBus,
    ) {
    }

    #[Get(
        '/products/{id}',
        summary: 'Show a product',
        tags: ['Products'],
        responses: [
            new Response(response: 404, description: 'The product does not exist'),
            new Response(response: 422, description: 'The id is not a UUID'),
        ],
        name: 'api_product',
    )]
    public function __invoke(
        #[Path(description: 'The id of the product', format: 'uuid')] string $id,
    ): ProductResponse {
        return ProductResponse::fromProduct($this->queryBus->ask(new FindProduct(new ProductId($id))));
    }
}
