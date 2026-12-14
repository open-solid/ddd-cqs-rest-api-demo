<?php

namespace App\Store\Product\Application\Product\Create;

use App\Store\Product\Domain\Model\Product;
use App\Store\Product\Domain\Model\ProductId;
use App\Store\Product\Domain\Model\Props\CreateProductProps;
use App\Store\Product\Domain\Repository\ProductRepository;
use OpenSolid\Core\Application\Command\Handler\Attribute\AsCommandHandler;

#[AsCommandHandler]
final readonly class CreateProductHandler
{
    public function __construct(
        private ProductRepository $products,
    ) {
    }

    public function __invoke(CreateProduct $command): Product
    {
        $product = Product::create(new CreateProductProps(ProductId::generate(), $command->name, $command->price));

        $this->products->add($product);

        return $product;
    }
}
