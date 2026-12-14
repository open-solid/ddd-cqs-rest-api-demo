<?php

namespace App\Store\Product\Domain\Event;

use OpenSolid\Core\Domain\Event\Message\DomainEvent;

final readonly class ProductCreated extends DomainEvent
{
    public function __construct(
        string $aggregateId,
        public string $name,
    ) {
        parent::__construct($aggregateId);
    }
}
