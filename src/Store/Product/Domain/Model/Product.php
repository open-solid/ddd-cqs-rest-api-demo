<?php

namespace App\Store\Product\Domain\Model;

use App\Store\Product\Domain\Event\ProductCreated;
use App\Store\Product\Domain\Event\ProductPriceChanged;
use App\Store\Product\Domain\Event\ProductRenamed;
use App\Store\Product\Domain\Model\Props\CreateProductProps;
use OpenSolid\Core\Domain\Event\Store\InMemoryEventStore;

class Product
{
    use InMemoryEventStore;

    public private(set) ProductId $id;
    public private(set) ProductName $name;
    public private(set) ProductPrice $price;
    public private(set) \DateTimeImmutable $createdAt;

    public static function create(CreateProductProps $props): self
    {
        $product = new self($props);
        $product->pushDomainEvent(new ProductCreated($props->id->value, $props->name->value));

        return $product;
    }

    public function rename(ProductName $name): void
    {
        if ($this->name->equals($name)) {
            return;
        }

        $this->name = $name;
        $this->pushDomainEvent(new ProductRenamed($this->id->value, $name->value));
    }

    public function changePrice(ProductPrice $price): void
    {
        if ($this->price->equals($price)) {
            return;
        }

        $this->price = $price;
        $this->pushDomainEvent(new ProductPriceChanged($this->id->value, $price->amount, $price->currency->value));
    }

    private function __construct(CreateProductProps $props)
    {
        $this->id = $props->id;
        $this->name = $props->name;
        $this->price = $props->price;
        $this->createdAt = new \DateTimeImmutable();
    }
}
