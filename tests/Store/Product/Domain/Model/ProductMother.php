<?php

namespace App\Tests\Store\Product\Domain\Model;

use App\Shared\Core\Domain\Model\CurrencyCode;
use App\Store\Product\Domain\Model\Product;
use App\Store\Product\Domain\Model\ProductId;
use App\Store\Product\Domain\Model\ProductName;
use App\Store\Product\Domain\Model\ProductPrice;
use App\Store\Product\Domain\Model\Props\CreateProductProps;

/**
 * Creates products with default values for the tests.
 */
final class ProductMother
{
    /**
     * @param bool        $pullEvents false keeps the ProductCreated event in the product
     * @param string|null $createdAt  the time of the creation, or null for the time of the test
     */
    public static function create(
        ?ProductId $id = null,
        string $name = 'Keyboard',
        int $amount = 4999,
        string $currency = 'USD',
        bool $pullEvents = true,
        ?string $createdAt = null,
    ): Product {
        $product = Product::create(new CreateProductProps(
            $id ?? ProductId::generate(),
            new ProductName($name),
            new ProductPrice($amount, new CurrencyCode($currency)),
        ));

        if ($pullEvents) {
            $product->pullDomainEvents();
        }

        if (null !== $createdAt) {
            // A product gets the time of its creation from the clock, and no method changes it.
            new \ReflectionProperty(Product::class, 'createdAt')->setValue($product, new \DateTimeImmutable($createdAt));
        }

        return $product;
    }
}
