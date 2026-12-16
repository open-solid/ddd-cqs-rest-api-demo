<?php

namespace App\Store\Product\Domain\Model;

use App\Shared\Core\Domain\Model\CurrencyCode;

/**
 * The numbers of the products of one currency. It is a read model: the events of the products
 * keep it up to date in a projection, and no query counts the products to give it.
 *
 * It is not an aggregate: it has no business rules, and it records no events.
 */
class ProductMetrics
{
    public private(set) CurrencyCode $currency;

    /**
     * The number of products that have a price in the currency. It can be zero or less for a
     * short time, when the events of a product arrive out of order.
     */
    public private(set) int $products;

    public function __construct(CurrencyCode $currency, int $products = 0)
    {
        $this->currency = $currency;
        $this->products = $products;
    }

    /**
     * Counts one product more.
     */
    public function increase(): void
    {
        ++$this->products;
    }

    /**
     * Counts one product less.
     */
    public function decrease(): void
    {
        --$this->products;
    }

    /**
     * Replaces the number with the result of a new count of the products.
     */
    public function recount(int $products): void
    {
        $this->products = $products;
    }
}
