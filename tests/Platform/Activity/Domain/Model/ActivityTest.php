<?php

namespace App\Tests\Platform\Activity\Domain\Model;

use App\Platform\Activity\Domain\Model\Activity;
use PHPUnit\Framework\TestCase;

final class ActivityTest extends TestCase
{
    public function testTheConstructorSetsTheProperties(): void
    {
        $occurredAt = new \DateTimeImmutable('2026-01-15 10:00:00');
        $payload = ['aggregateId' => '0197a5d6-3c5e-7b3a-9c41-2f6d8e4b1a71', 'name' => 'Mouse'];

        $activity = new Activity('0197a5d6-3c5e-7b3a-9c41-2f6d8e4b1a70', 'ProductRenamed', $payload, $occurredAt);

        self::assertSame('0197a5d6-3c5e-7b3a-9c41-2f6d8e4b1a70', $activity->id);
        self::assertSame('ProductRenamed', $activity->event);
        self::assertSame($payload, $activity->payload);
        self::assertSame($occurredAt, $activity->occurredAt);
    }
}
