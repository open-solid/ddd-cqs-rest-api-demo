<?php

namespace App\Store\Product\Application\Product\Create;

use App\Store\Product\Domain\Model\Product;
use App\Store\Product\Domain\Model\ProductName;
use App\Store\Product\Domain\Model\ProductPrice;
use OpenSolid\Core\Application\Command\Message\Command;

/**
 * @extends Command<Product>
 */
final readonly class CreateProduct extends Command
{
    public function __construct(
        public ProductName $name,
        public ProductPrice $price,
    ) {
    }
}
