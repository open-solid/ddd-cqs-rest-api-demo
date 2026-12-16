<?php

namespace App\Tests\Platform\Activity\Domain\Model;

use App\Platform\Activity\Domain\Model\Activity;
use Symfony\Component\Uid\Uuid;

/**
 * Creates activities with default values for the tests.
 */
final class ActivityMother
{
    /**
     * @param array<string, mixed> $payload
     */
    public static function record(
        ?string $id = null,
        string $event = 'ProductCreated',
        array $payload = [],
        string $occurredAt = '2026-01-15 10:00:00',
    ): Activity {
        return new Activity(
            $id ?? self::id(),
            $event,
            $payload,
            new \DateTimeImmutable($occurredAt),
        );
    }

    /**
     * A new id, as the id of a domain event.
     */
    public static function id(): string
    {
        return Uuid::v7()->toRfc4122();
    }
}
