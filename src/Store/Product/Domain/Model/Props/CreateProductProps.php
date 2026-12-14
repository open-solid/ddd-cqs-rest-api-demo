<?php

namespace App\Store\Product\Domain\Model\Props;

use App\Store\Product\Domain\Model\ProductId;
use App\Store\Product\Domain\Model\ProductName;
use App\Store\Product\Domain\Model\ProductPrice;

final readonly class CreateProductProps
{
    public function __construct(
        public ProductId $id,
        public ProductName $name,
        public ProductPrice $price,
    ) {
    }
}
