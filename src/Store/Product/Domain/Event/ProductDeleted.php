<?php

namespace App\Store\Product\Domain\Event;

use OpenSolid\Core\Domain\Event\Message\DomainEvent;

/**
 * The event holds the price of the product at the time of the deletion, because a subscriber
 * cannot read a deleted product.
 */
final readonly class ProductDeleted extends DomainEvent
{
    /**
     * @param int    $amount   in the minor unit of the currency (cents for USD)
     * @param string $currency ISO 4217 code
     */
    public function __construct(
        string $aggregateId,
        public int $amount,
        public string $currency,
    ) {
        parent::__construct($aggregateId);
    }
}
