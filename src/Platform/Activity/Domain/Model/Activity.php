<?php

namespace App\Platform\Activity\Domain\Model;

/**
 * One entry of the activity log: a domain event, with its values and its time.
 *
 * It is a read-only model: it does not change after its creation, and it has no business rules.
 * Thus its values are primitive types, and it records no event.
 */
class Activity
{
    /**
     * @param string             $id         the id of the domain event
     * @param string             $event      the name of the domain event, such as "ProductRenamed"
     * @param string             $payload    all the data of the domain event, as a JSON text
     * @param \DateTimeImmutable $occurredAt the time of the domain event
     */
    public function __construct(
        public private(set) string $id,
        public private(set) string $event,
        public private(set) string $payload,
        public private(set) \DateTimeImmutable $occurredAt,
    ) {
    }
}
