<?php

namespace App\Store\Product\Domain\Model;

use App\Store\Product\Domain\Event\ProductCreated;
use OpenSolid\Core\Domain\Event\Store\InMemoryEventStore;

class Product
{
    use InMemoryEventStore;

    public private(set) \DateTimeImmutable $createdAt;

    public static function create(ProductId $id, ProductName $name, ProductPrice $price): self
    {
        $product = new self($id, $name, $price);
        $product->pushDomainEvent(new ProductCreated($id->value, $name->value));

        return $product;
    }

    public function rename(ProductName $name): void
    {
        $this->name = $name;
    }

    public function changePrice(ProductPrice $price): void
    {
        $this->price = $price;
    }

    private function __construct(
        public private(set) ProductId $id,
        public private(set) ProductName $name,
        public private(set) ProductPrice $price,
    ) {
        $this->createdAt = new \DateTimeImmutable();
    }
}
