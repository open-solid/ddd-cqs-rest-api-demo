<?php

namespace App\Store\Product\Domain\Event;

use OpenSolid\Core\Domain\Event\Message\DomainEvent;

/**
 * The event holds the price before the change also. Thus a subscriber does not need the events
 * of a product in their order to know what changed.
 */
final readonly class ProductPriceChanged extends DomainEvent
{
    /**
     * @param int    $amount           in the minor unit of the currency (cents for USD)
     * @param string $currency         ISO 4217 code
     * @param int    $previousAmount   the amount before the change
     * @param string $previousCurrency the currency before the change
     */
    public function __construct(
        string $aggregateId,
        public int $amount,
        public string $currency,
        public int $previousAmount,
        public string $previousCurrency,
    ) {
        parent::__construct($aggregateId);
    }
}
