<?php

namespace App\Store\Product\Application\Product\Delete;

use App\Store\Product\Application\Product\Find\ProductFinder;
use App\Store\Product\Domain\Repository\ProductRepository;
use OpenSolid\Core\Application\Command\Handler\Attribute\AsCommandHandler;

#[AsCommandHandler]
final readonly class DeleteProductHandler
{
    public function __construct(
        private ProductFinder $finder,
        private ProductRepository $products,
    ) {
    }

    public function __invoke(DeleteProduct $command): void
    {
        $product = $this->finder->find($command->id);
        $product->delete();

        $this->products->remove($product);
    }
}
