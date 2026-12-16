<?php

namespace Api\Presentation\Product;

use App\Store\Product\Application\Product\Search\ProductListItem;
use App\Store\Product\Domain\Model\Product;
use OpenApi\Attributes\Property;
use OpenApi\Attributes\Schema;

/**
 * A product of the store.
 */
#[Schema]
final readonly class ProductResponse
{
    /**
     * @param int    $amount   the price, in the minor unit of the currency (cents for USD)
     * @param string $currency the ISO 4217 code of the currency of the price
     */
    public function __construct(
        #[Property(format: 'uuid', example: '0198d3a5-6f0e-7c7b-9d53-2f6d2f1f8a10')]
        public string $id,
        #[Property(example: 'Keyboard')]
        public string $name,
        #[Property(description: 'The price, in the minor unit of the currency (cents for USD)', minimum: 0, example: 4999)]
        public int $amount,
        #[Property(description: 'The ISO 4217 code of the currency of the price', pattern: '^[A-Z]{3}$', example: 'USD')]
        public string $currency,
        #[Property(example: '2026-01-15T10:30:00+00:00')]
        public \DateTimeImmutable $createdAt,
    ) {
    }

    public static function fromProduct(Product $product): self
    {
        return new self(
            $product->id->value,
            $product->name->value,
            $product->price->amount,
            $product->price->currency->value,
            $product->createdAt,
        );
    }

    public static function fromListItem(ProductListItem $item): self
    {
        return new self($item->id, $item->name, $item->amount, $item->currency, $item->createdAt);
    }
}
