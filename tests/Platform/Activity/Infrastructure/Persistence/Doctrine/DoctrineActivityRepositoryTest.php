<?php

namespace App\Tests\Platform\Activity\Infrastructure\Persistence\Doctrine;

use Admin\Tests\AdminKernelTestCase;
use App\Platform\Activity\Domain\Model\Activity;
use App\Platform\Activity\Infrastructure\Persistence\Doctrine\DoctrineActivityRepository;
use App\Tests\Platform\Activity\Domain\Model\ActivityMother;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The schema tool creates the table of the activities from the XML mapping.
 */
final class DoctrineActivityRepositoryTest extends AdminKernelTestCase
{
    private EntityManagerInterface $em;
    private DoctrineActivityRepository $activities;

    protected function setUp(): void
    {
        $this->em = self::createSchema();
        $this->activities = new DoctrineActivityRepository($this->em);
    }

    public function testStoresAnActivityWithItsPayload(): void
    {
        $id = ActivityMother::id();
        $payload = sprintf('{"aggregateId":"%s","name":"Teclado ñ","amount":3999,"currency":"EUR"}', ActivityMother::id());

        $this->activities->add(ActivityMother::record($id, 'ProductPriceChanged', $payload, '2026-01-15 10:00:00'));
        $this->em->flush();
        $this->em->clear();

        $activity = $this->activities->ofId($id);
        self::assertNotNull($activity);
        self::assertSame($id, $activity->id);
        self::assertSame('ProductPriceChanged', $activity->event);
        self::assertSame($payload, $activity->payload);
        self::assertEquals(new \DateTimeImmutable('2026-01-15 10:00:00'), $activity->occurredAt);
    }

    public function testThePayloadIsTheSameTextInTheDatabase(): void
    {
        $id = ActivityMother::id();

        $this->activities->add(ActivityMother::record($id, payload: '{"name":"Ratón ñ","url":"https://example.com/a"}'));
        $this->em->flush();

        self::assertSame(
            '{"name":"Ratón ñ","url":"https://example.com/a"}',
            $this->em->getConnection()->fetchOne('SELECT payload FROM activity WHERE id = ?', [$id]),
        );
    }

    public function testHasNoActivityForAnIdWithoutARow(): void
    {
        $this->activities->add(ActivityMother::record());
        $this->em->flush();

        self::assertNull($this->activities->ofId(ActivityMother::id()));
    }

    public function testSearchesTheActivitiesOfAnEventWithCriteria(): void
    {
        $this->activities->add(ActivityMother::record(event: 'ProductRenamed', payload: '{"name":"Mouse"}', occurredAt: '2026-01-15 10:00:00'));
        $this->activities->add(ActivityMother::record(event: 'ProductDeleted', occurredAt: '2026-01-15 11:00:00'));
        $this->activities->add(ActivityMother::record(event: 'ProductRenamed', payload: '{"name":"Keyboard"}', occurredAt: '2026-01-15 12:00:00'));
        $this->em->flush();
        $this->em->clear();

        $all = $this->activities->search(Criteria::create());
        $renamed = $this->activities->search(
            Criteria::create()
                ->where(Criteria::expr()->eq('event', 'ProductRenamed'))
                ->orderBy(['occurredAt' => \SortDirection::Descending, 'id' => \SortDirection::Descending]),
        );

        self::assertCount(3, $all);
        self::assertSame(
            ['{"name":"Keyboard"}', '{"name":"Mouse"}'],
            array_map(static fn (Activity $activity): string => $activity->payload, $renamed->toArray()),
        );
    }

    public function testFindsNoActivitiesInAnEmptyTable(): void
    {
        self::assertCount(0, $this->activities->search(Criteria::create()));
    }

    public function testGivesEachEventOfTheLogOneTimeInTheOrderOfTheAlphabet(): void
    {
        $this->activities->add(ActivityMother::record(event: 'ProductRenamed'));
        $this->activities->add(ActivityMother::record(event: 'ProductCreated'));
        $this->activities->add(ActivityMother::record(event: 'ProductRenamed'));
        $this->activities->add(ActivityMother::record(event: 'OrderPlaced'));
        $this->em->flush();

        self::assertSame(['OrderPlaced', 'ProductCreated', 'ProductRenamed'], $this->activities->events('', 10));
    }

    public function testGivesTheEventsWithTheTextInTheirName(): void
    {
        $this->activities->add(ActivityMother::record(event: 'ProductRenamed'));
        $this->activities->add(ActivityMother::record(event: 'ProductCreated'));
        $this->activities->add(ActivityMother::record(event: 'OrderPlaced'));
        $this->em->flush();

        self::assertSame(['ProductCreated', 'ProductRenamed'], $this->activities->events('Product', 10));
        // The case of the letters makes no difference.
        self::assertSame(['ProductRenamed'], $this->activities->events('RENAMED', 10));
        self::assertSame([], $this->activities->events('Customer', 10));
    }

    public function testTheTextOfTheEventsIsNotAPattern(): void
    {
        $this->activities->add(ActivityMother::record(event: 'ProductRenamed'));
        $this->activities->add(ActivityMother::record(event: 'Product_Renamed'));
        $this->activities->add(ActivityMother::record(event: 'Sale50%Started'));
        $this->activities->add(ActivityMother::record(event: 'Stock!Low'));
        $this->em->flush();

        self::assertSame(['Product_Renamed'], $this->activities->events('t_R', 10));
        self::assertSame(['Sale50%Started'], $this->activities->events('%', 10));
        self::assertSame(['Stock!Low'], $this->activities->events('!', 10));
    }

    public function testGivesNoMoreEventsThanTheLimit(): void
    {
        $this->activities->add(ActivityMother::record(event: 'ProductRenamed'));
        $this->activities->add(ActivityMother::record(event: 'ProductCreated'));
        $this->activities->add(ActivityMother::record(event: 'ProductCreated'));
        $this->activities->add(ActivityMother::record(event: 'ProductDeleted'));
        $this->em->flush();

        self::assertSame(['ProductCreated', 'ProductDeleted'], $this->activities->events('Product', 2));
    }

    public function testGivesNoEventForAnEmptyTable(): void
    {
        self::assertSame([], $this->activities->events('', 10));
    }
}
