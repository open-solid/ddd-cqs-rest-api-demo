<?php

namespace App\Platform\Activity\Application\Activity\Record;

use OpenSolid\Core\Application\Command\Message\Command;

/**
 * Adds one activity to the activity log. A command with the id of an activity that the log has
 * changes nothing.
 *
 * An activity is a read-only model with primitive types, so the command has primitive types also.
 *
 * @extends Command<void>
 */
final readonly class RecordActivity extends Command
{
    /**
     * @param string             $id         the id of the domain event
     * @param string             $event      the name of the domain event, such as "ProductRenamed"
     * @param string             $payload    all the data of the domain event, as a JSON text
     * @param \DateTimeImmutable $occurredAt the time of the domain event
     */
    public function __construct(
        public string $id,
        public string $event,
        public string $payload,
        public \DateTimeImmutable $occurredAt,
    ) {
    }
}
