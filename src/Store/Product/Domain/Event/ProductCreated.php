<?php

namespace App\Store\Product\Domain\Event;

use OpenSolid\Core\Domain\Event\Message\DomainEvent;

final readonly class ProductCreated extends DomainEvent
{
    /**
     * @param int    $amount   in the minor unit of the currency (cents for USD)
     * @param string $currency ISO 4217 code
     */
    public function __construct(
        string $aggregateId,
        public string $name,
        public int $amount,
        public string $currency,
    ) {
        parent::__construct($aggregateId);
    }
}
