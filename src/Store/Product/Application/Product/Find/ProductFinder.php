<?php

namespace App\Store\Product\Application\Product\Find;

use App\Store\Product\Domain\Error\ProductNotFound;
use App\Store\Product\Domain\Model\Product;
use App\Store\Product\Domain\Model\ProductId;
use App\Store\Product\Domain\Repository\ProductRepository;

final readonly class ProductFinder
{
    public function __construct(
        private ProductRepository $products,
    ) {
    }

    /**
     * @throws ProductNotFound
     */
    public function find(ProductId $id): Product
    {
        return $this->products->ofId($id) ?? throw ProductNotFound::withId($id);
    }
}
