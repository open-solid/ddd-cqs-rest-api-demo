<?php

namespace App\Store\Product\Application\Product\Find;

use App\Store\Product\Domain\Model\Product;
use OpenSolid\Core\Application\Query\Handler\Attribute\AsQueryHandler;

#[AsQueryHandler]
final readonly class FindProductHandler
{
    public function __construct(
        private ProductFinder $finder,
    ) {
    }

    public function __invoke(FindProduct $query): Product
    {
        return $this->finder->find($query->id);
    }
}
