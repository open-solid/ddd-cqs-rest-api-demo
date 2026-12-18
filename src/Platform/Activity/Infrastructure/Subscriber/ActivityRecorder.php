<?php

namespace App\Platform\Activity\Infrastructure\Subscriber;

use App\Platform\Activity\Application\Activity\Record\RecordActivity;
use OpenSolid\Core\Application\Command\Bus\CommandBus;
use OpenSolid\Core\Domain\Event\Message\DomainEvent;
use OpenSolid\Core\Infrastructure\Bus\Event\Subscriber\Attribute\AsDomainEventSubscriber;

/**
 * Records each domain event of the application in the activity log.
 *
 * The type of the parameter is the base class of the domain events. Messenger gives a message to
 * the handlers of its class and of each parent class, so this subscriber gets the events of all
 * modules. A new event, a new aggregate and a new module need no change here.
 *
 * Each event gives all the values of its activity. Thus the log is the same when the events
 * arrive in another order, and an event that arrives two times gives one activity.
 */
#[AsDomainEventSubscriber]
final readonly class ActivityRecorder
{
    public function __construct(
        private CommandBus $commandBus,
    ) {
    }

    public function __invoke(DomainEvent $event): void
    {
        // The payload has all the data of the event: each public property, with its name.
        $data = [];

        foreach (get_object_vars($event) as $name => $value) {
            if (\is_string($name)) {
                // A time is a text in the JSON of the payload, with its milliseconds and its time zone.
                $data[$name] = $value instanceof \DateTimeInterface ? $value->format(\DateTimeInterface::RFC3339_EXTENDED) : $value;
            }
        }

        // The payload is a JSON text in the format that a page shows: a value on each line, with
        // the letters and the slashes of a text as they are. Thus a reader shows it as it is.
        $payload = json_encode($data, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_PRESERVE_ZERO_FRACTION | \JSON_THROW_ON_ERROR);

        $this->commandBus->execute(new RecordActivity(
            $event->id,
            new \ReflectionClass($event)->getShortName(),
            $payload,
            $event->occurredOn,
        ));
    }
}
