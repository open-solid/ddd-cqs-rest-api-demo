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
     * @param bool $pullEvents false keeps the ProductCreated event in the product
     */
    public static function create(
        ?ProductId $id = null,
        string $name = 'Keyboard',
        int $amount = 4999,
        string $currency = 'USD',
        bool $pullEvents = true,
    ): Product {
        $product = Product::create(new CreateProductProps(
            $id ?? ProductId::generate(),
            new ProductName($name),
            new ProductPrice($amount, new CurrencyCode($currency)),
        ));

        if ($pullEvents) {
            $product->pullDomainEvents();
        }

        return $product;
    }
}
