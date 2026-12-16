<?php

namespace Admin\Product\Presentation\Services;

use App\Shared\Core\Domain\Error\InvalidIdentifier;
use App\Store\Product\Application\Product\Find\FindProduct;
use App\Store\Product\Domain\Error\ProductNotFound;
use App\Store\Product\Domain\Model\Product;
use App\Store\Product\Domain\Model\ProductId;
use OpenSolid\Core\Application\Query\Bus\QueryBus;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Finds the product of a URL. The id comes from the user, so an id that is not valid and a
 * product that does not exist give a 404 page.
 */
final readonly class ProductLookup
{
    public function __construct(
        private QueryBus $queryBus,
    ) {
    }

    /**
     * @throws NotFoundHttpException
     */
    public function find(string $id): Product
    {
        try {
            return $this->queryBus->ask(new FindProduct(new ProductId($id)));
        } catch (InvalidIdentifier|ProductNotFound $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        }
    }
}
