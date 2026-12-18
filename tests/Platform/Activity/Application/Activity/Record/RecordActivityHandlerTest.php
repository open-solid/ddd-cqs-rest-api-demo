<?php

namespace App\Tests\Platform\Activity\Application\Activity\Record;

use App\Platform\Activity\Application\Activity\Record\RecordActivity;
use App\Platform\Activity\Application\Activity\Record\RecordActivityHandler;
use App\Tests\Platform\Activity\Domain\Model\ActivityMother;
use App\Tests\Platform\Activity\Domain\Repository\InMemoryActivityRepository;
use PHPUnit\Framework\TestCase;

final class RecordActivityHandlerTest extends TestCase
{
    public function testAddsTheActivityToTheLog(): void
    {
        $activities = new InMemoryActivityRepository();
        $id = ActivityMother::id();
        $payload = sprintf('{"aggregateId":"%s","amount":3999,"currency":"EUR"}', ActivityMother::id());
        $occurredAt = new \DateTimeImmutable('2026-01-15 10:00:00');

        new RecordActivityHandler($activities)(new RecordActivity($id, 'ProductPriceChanged', $payload, $occurredAt));

        $activity = $activities->ofId($id);
        self::assertNotNull($activity);
        self::assertSame($id, $activity->id);
        self::assertSame('ProductPriceChanged', $activity->event);
        self::assertSame($payload, $activity->payload);
        self::assertSame($occurredAt, $activity->occurredAt);
        self::assertCount(1, $activities->all());
    }

    public function testKeepsTheOtherActivitiesOfTheLog(): void
    {
        $first = ActivityMother::record();
        $activities = new InMemoryActivityRepository($first);
        $id = ActivityMother::id();

        new RecordActivityHandler($activities)(new RecordActivity($id, 'ProductRenamed', '{"name":"Mouse"}', new \DateTimeImmutable()));

        self::assertCount(2, $activities->all());
        self::assertSame($first, $activities->ofId($first->id));
        self::assertNotNull($activities->ofId($id));
    }

    public function testAnEventThatArrivesTwoTimesGivesOneActivity(): void
    {
        $recorded = ActivityMother::record(event: 'ProductCreated', payload: '{"name":"Keyboard"}', occurredAt: '2026-01-15 10:00:00');
        $activities = new InMemoryActivityRepository($recorded);

        new RecordActivityHandler($activities)(new RecordActivity(
            $recorded->id,
            'ProductCreated',
            '{"name":"Keyboard"}',
            new \DateTimeImmutable('2026-01-15 10:00:00'),
        ));

        self::assertSame([$recorded], $activities->all());
    }
}
