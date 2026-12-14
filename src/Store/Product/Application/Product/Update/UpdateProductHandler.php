<?php

namespace App\Store\Product\Application\Product\Update;

use App\Store\Product\Application\Product\Find\ProductFinder;
use App\Store\Product\Domain\Model\Product;
use OpenSolid\Core\Application\Command\Handler\Attribute\AsCommandHandler;

#[AsCommandHandler]
final readonly class UpdateProductHandler
{
    public function __construct(
        private ProductFinder $finder,
    ) {
    }

    public function __invoke(UpdateProduct $command): Product
    {
        $product = $this->finder->find($command->id);

        $product->rename($command->name);
        $product->changePrice($command->price);

        return $product;
    }
}
