<?php

namespace App\Store\Product\Application\Product\Update;

use App\Store\Product\Domain\Model\Product;
use App\Store\Product\Domain\Model\ProductId;
use App\Store\Product\Domain\Model\ProductName;
use App\Store\Product\Domain\Model\ProductPrice;
use OpenSolid\Core\Application\Command\Message\Command;

/**
 * @extends Command<Product>
 */
final readonly class UpdateProduct extends Command
{
    public function __construct(
        public ProductId $id,
        public ProductName $name,
        public ProductPrice $price,
    ) {
    }
}
