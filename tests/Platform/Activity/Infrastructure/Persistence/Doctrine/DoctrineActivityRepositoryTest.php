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
        $payload = ['aggregateId' => ActivityMother::id(), 'name' => 'Teclado ñ', 'amount' => 3999, 'currency' => 'EUR'];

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

    public function testThePayloadIsJsonInTheDatabase(): void
    {
        $id = ActivityMother::id();

        $this->activities->add(ActivityMother::record($id, payload: ['name' => 'Mouse', 'amount' => 3999]));
        $this->em->flush();

        $json = $this->em->getConnection()->fetchOne('SELECT payload FROM activity WHERE id = ?', [$id]);
        self::assertIsString($json);
        self::assertJsonStringEqualsJsonString('{"name":"Mouse","amount":3999}', $json);
    }

    public function testHasNoActivityForAnIdWithoutARow(): void
    {
        $this->activities->add(ActivityMother::record());
        $this->em->flush();

        self::assertNull($this->activities->ofId(ActivityMother::id()));
    }

    public function testSearchesTheActivitiesOfAnEventWithCriteria(): void
    {
        $this->activities->add(ActivityMother::record(event: 'ProductRenamed', payload: ['name' => 'Mouse'], occurredAt: '2026-01-15 10:00:00'));
        $this->activities->add(ActivityMother::record(event: 'ProductDeleted', occurredAt: '2026-01-15 11:00:00'));
        $this->activities->add(ActivityMother::record(event: 'ProductRenamed', payload: ['name' => 'Keyboard'], occurredAt: '2026-01-15 12:00:00'));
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
            [['name' => 'Keyboard'], ['name' => 'Mouse']],
            array_map(static fn (Activity $activity): array => $activity->payload, $renamed->toArray()),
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

        self::assertSame(['OrderPlaced', 'ProductCreated', 'ProductRenamed'], $this->activities->events());
    }

    public function testGivesNoEventForAnEmptyTable(): void
    {
        self::assertSame([], $this->activities->events());
    }
}
