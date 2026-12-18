<?php

namespace App\Tests\Platform\Activity\Application\Activity\Search;

use App\Platform\Activity\Application\Activity\Search\ActivitySort;
use App\Platform\Activity\Application\Activity\Search\SearchActivities;
use App\Platform\Activity\Application\Activity\Search\SearchActivitiesHandler;
use App\Platform\Activity\Domain\Model\Activity;
use App\Shared\Core\Domain\Model\Pagination;
use App\Tests\Platform\Activity\Domain\Model\ActivityMother;
use App\Tests\Platform\Activity\Domain\Repository\InMemoryActivityRepository;
use OpenSolid\Core\Domain\Repository\Paginator;
use PHPUnit\Framework\TestCase;

final class SearchActivitiesHandlerTest extends TestCase
{
    public function testReturnsTheActivitiesWithTheNewestFirst(): void
    {
        $handler = self::handler(
            ActivityMother::record(event: 'ProductRenamed', occurredAt: '2026-01-15 11:00:00'),
            ActivityMother::record(event: 'ProductCreated', occurredAt: '2026-01-15 10:00:00'),
            ActivityMother::record(event: 'ProductDeleted', occurredAt: '2026-01-15 12:00:00'),
        );

        $result = $handler(new SearchActivities());

        self::assertSame(['ProductDeleted', 'ProductRenamed', 'ProductCreated'], self::events($result));
        self::assertSame(3, $result->getTotalItems());
    }

    public function testReturnsTheActivitiesWithTheOldestFirst(): void
    {
        $handler = self::handler(
            ActivityMother::record(event: 'ProductRenamed', occurredAt: '2026-01-15 11:00:00'),
            ActivityMother::record(event: 'ProductCreated', occurredAt: '2026-01-15 10:00:00'),
            ActivityMother::record(event: 'ProductDeleted', occurredAt: '2026-01-15 12:00:00'),
        );

        $result = $handler(new SearchActivities(direction: \SortDirection::Ascending));

        self::assertSame(['ProductCreated', 'ProductRenamed', 'ProductDeleted'], self::events($result));
    }

    public function testSortsTheActivitiesByTheNameOfTheirEvent(): void
    {
        $handler = self::handler(
            ActivityMother::record(event: 'ProductRenamed', occurredAt: '2026-01-15 11:00:00'),
            ActivityMother::record(event: 'ProductCreated', occurredAt: '2026-01-15 10:00:00'),
            ActivityMother::record(event: 'ProductDeleted', occurredAt: '2026-01-15 12:00:00'),
        );

        self::assertSame(
            ['ProductCreated', 'ProductDeleted', 'ProductRenamed'],
            self::events($handler(new SearchActivities(sort: ActivitySort::Event, direction: \SortDirection::Ascending))),
        );
        self::assertSame(
            ['ProductRenamed', 'ProductDeleted', 'ProductCreated'],
            self::events($handler(new SearchActivities(sort: ActivitySort::Event, direction: \SortDirection::Descending))),
        );
    }

    public function testTheActivitiesOfOneEventHaveTheNewestFirstInTheTwoDirections(): void
    {
        $old = ActivityMother::record(event: 'ProductRenamed', occurredAt: '2026-01-15 10:00:00');
        $new = ActivityMother::record(event: 'ProductRenamed', occurredAt: '2026-01-15 12:00:00');
        $created = ActivityMother::record(event: 'ProductCreated', occurredAt: '2026-01-15 11:00:00');
        $handler = self::handler($old, $created, $new);

        self::assertSame(
            [$created, $new, $old],
            iterator_to_array($handler(new SearchActivities(sort: ActivitySort::Event, direction: \SortDirection::Ascending)), false),
        );
        self::assertSame(
            [$new, $old, $created],
            iterator_to_array($handler(new SearchActivities(sort: ActivitySort::Event, direction: \SortDirection::Descending)), false),
        );
    }

    public function testReturnsTheActivitiesOfTheLog(): void
    {
        $activity = ActivityMother::record(event: 'ProductPriceChanged');

        $items = iterator_to_array(self::handler($activity)(new SearchActivities()), false);

        self::assertSame([$activity], $items);
    }

    public function testReturnsOnlyTheActivitiesOfTheEvent(): void
    {
        $first = ActivityMother::record(event: 'ProductRenamed', occurredAt: '2026-01-15 10:00:00');
        $second = ActivityMother::record(event: 'ProductRenamed', occurredAt: '2026-01-15 12:00:00');
        $handler = self::handler(
            $first,
            ActivityMother::record(event: 'ProductDeleted', occurredAt: '2026-01-15 11:00:00'),
            $second,
        );

        $result = $handler(new SearchActivities(event: 'ProductRenamed'));

        self::assertSame([$second, $first], iterator_to_array($result, false));
        self::assertSame(2, $result->getTotalItems());
    }

    public function testTheEventOfTheFilterIsTheCompleteName(): void
    {
        $handler = self::handler(ActivityMother::record(event: 'ProductRenamed'));

        self::assertCount(0, $handler(new SearchActivities(event: 'Product')));
        self::assertCount(0, $handler(new SearchActivities(event: 'productrenamed')));
    }

    public function testReturnsOnePageOfTheActivities(): void
    {
        $handler = self::handler(
            ActivityMother::record(event: 'ProductCreated', occurredAt: '2026-01-15 10:00:00'),
            ActivityMother::record(event: 'ProductRenamed', occurredAt: '2026-01-15 11:00:00'),
            ActivityMother::record(event: 'ProductPriceChanged', occurredAt: '2026-01-15 12:00:00'),
            ActivityMother::record(event: 'ProductRenamed', occurredAt: '2026-01-15 13:00:00'),
            ActivityMother::record(event: 'ProductDeleted', occurredAt: '2026-01-15 14:00:00'),
        );

        $result = $handler(new SearchActivities(new Pagination(2, 2)));

        self::assertSame(['ProductPriceChanged', 'ProductRenamed'], self::events($result));
        self::assertSame(2, $result->getCurrentPage());
        self::assertSame(3, $result->getLastPage());
        self::assertSame(5, $result->getTotalItems());
    }

    public function testReturnsAnEmptyPageWhenTheEventHasNoActivities(): void
    {
        $result = self::handler(ActivityMother::record(event: 'ProductCreated'))(new SearchActivities(event: 'ProductDeleted'));

        self::assertCount(0, $result);
        self::assertSame(0, $result->getTotalItems());
    }

    public function testReturnsAnEmptyPageWhenTheLogIsEmpty(): void
    {
        $result = self::handler()(new SearchActivities());

        self::assertCount(0, $result);
        self::assertSame(0, $result->getTotalItems());
    }

    private static function handler(Activity ...$activities): SearchActivitiesHandler
    {
        return new SearchActivitiesHandler(new InMemoryActivityRepository(...$activities));
    }

    /**
     * @param Paginator<Activity> $result
     *
     * @return list<string>
     */
    private static function events(Paginator $result): array
    {
        return array_map(static fn (Activity $activity): string => $activity->event, iterator_to_array($result, false));
    }
}
