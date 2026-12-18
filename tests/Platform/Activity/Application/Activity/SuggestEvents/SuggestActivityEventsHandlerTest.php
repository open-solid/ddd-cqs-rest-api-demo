<?php

namespace App\Tests\Platform\Activity\Application\Activity\SuggestEvents;

use App\Platform\Activity\Application\Activity\SuggestEvents\SuggestActivityEvents;
use App\Platform\Activity\Application\Activity\SuggestEvents\SuggestActivityEventsHandler;
use App\Tests\Platform\Activity\Domain\Model\ActivityMother;
use App\Tests\Platform\Activity\Domain\Repository\InMemoryActivityRepository;
use PHPUnit\Framework\TestCase;

final class SuggestActivityEventsHandlerTest extends TestCase
{
    public function testReturnsEachEventOfTheLogOneTimeInTheOrderOfTheAlphabet(): void
    {
        $handler = new SuggestActivityEventsHandler(new InMemoryActivityRepository(
            ActivityMother::record(event: 'ProductRenamed'),
            ActivityMother::record(event: 'ProductCreated'),
            ActivityMother::record(event: 'ProductRenamed'),
            ActivityMother::record(event: 'OrderPlaced'),
        ));

        self::assertSame(['OrderPlaced', 'ProductCreated', 'ProductRenamed'], $handler(new SuggestActivityEvents('')));
    }

    public function testReturnsTheEventsWithTheTextInTheirName(): void
    {
        $handler = new SuggestActivityEventsHandler(new InMemoryActivityRepository(
            ActivityMother::record(event: 'ProductRenamed'),
            ActivityMother::record(event: 'ProductCreated'),
            ActivityMother::record(event: 'OrderPlaced'),
        ));

        self::assertSame(['ProductCreated', 'ProductRenamed'], $handler(new SuggestActivityEvents('product')));
        // The case of the letters makes no difference.
        self::assertSame(['ProductRenamed'], $handler(new SuggestActivityEvents('RENAMED')));
        self::assertSame([], $handler(new SuggestActivityEvents('Customer')));
    }

    public function testReturnsNoMoreEventsThanTheLimit(): void
    {
        $handler = new SuggestActivityEventsHandler(new InMemoryActivityRepository(
            ActivityMother::record(event: 'ProductRenamed'),
            ActivityMother::record(event: 'ProductCreated'),
            ActivityMother::record(event: 'ProductDeleted'),
        ));

        self::assertSame(['ProductCreated', 'ProductDeleted'], $handler(new SuggestActivityEvents('Product', 2)));
    }

    public function testTheDefaultLimitIsTheLimitOfTheQuery(): void
    {
        self::assertSame(SuggestActivityEvents::LIMIT, new SuggestActivityEvents('Product')->limit);
    }

    public function testReturnsNoEventWhenTheLogIsEmpty(): void
    {
        self::assertSame([], new SuggestActivityEventsHandler(new InMemoryActivityRepository())(new SuggestActivityEvents('')));
    }
}
