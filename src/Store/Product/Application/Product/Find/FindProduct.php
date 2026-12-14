<?php

namespace App\Store\Product\Application\Product\Find;

use App\Store\Product\Domain\Model\Product;
use App\Store\Product\Domain\Model\ProductId;
use OpenSolid\Core\Application\Query\Message\Query;

/**
 * @extends Query<Product>
 */
final readonly class FindProduct extends Query
{
    public function __construct(
        public ProductId $id,
    ) {
    }
}
