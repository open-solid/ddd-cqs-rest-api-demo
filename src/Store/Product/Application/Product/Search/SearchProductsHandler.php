<?php

namespace App\Store\Product\Application\Product\Search;

use App\Store\Product\Domain\Model\Product;
use App\Store\Product\Domain\Repository\ProductRepository;
use Doctrine\Common\Collections\Criteria;
use OpenSolid\Core\Application\Query\Handler\Attribute\AsQueryHandler;
use OpenSolid\Core\Domain\Repository\Collection;

#[AsQueryHandler]
final readonly class SearchProductsHandler
{
    public function __construct(
        private ProductRepository $products,
    ) {
    }

    /**
     * @return Collection<int, Product>
     */
    public function __invoke(SearchProducts $query): Collection
    {
        return $this->products->search(Criteria::create());
    }
}
