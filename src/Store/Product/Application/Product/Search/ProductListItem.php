<?php

namespace App\Store\Product\Application\Product\Search;

use App\Store\Product\Domain\Model\Product;

/**
 * One product in a page of the search results.
 */
final readonly class ProductListItem
{
    /**
     * @param int    $amount   in the minor unit of the currency (cents for USD)
     * @param string $currency ISO 4217 code
     */
    public function __construct(
        public string $id,
        public string $name,
        public int $amount,
        public string $currency,
        public \DateTimeImmutable $createdAt,
    ) {
    }

    public static function from(Product $product): self
    {
        return new self(
            $product->id->value,
            $product->name->value,
            $product->price->amount,
            $product->price->currency->value,
            $product->createdAt,
        );
    }
}
