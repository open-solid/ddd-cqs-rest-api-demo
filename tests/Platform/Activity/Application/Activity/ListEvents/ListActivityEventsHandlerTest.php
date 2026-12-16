<?php

namespace App\Tests\Platform\Activity\Application\Activity\ListEvents;

use App\Platform\Activity\Application\Activity\ListEvents\ListActivityEvents;
use App\Platform\Activity\Application\Activity\ListEvents\ListActivityEventsHandler;
use App\Tests\Platform\Activity\Domain\Model\ActivityMother;
use App\Tests\Platform\Activity\Domain\Repository\InMemoryActivityRepository;
use PHPUnit\Framework\TestCase;

final class ListActivityEventsHandlerTest extends TestCase
{
    public function testReturnsEachEventOfTheLogOneTimeInTheOrderOfTheAlphabet(): void
    {
        $handler = new ListActivityEventsHandler(new InMemoryActivityRepository(
            ActivityMother::record(event: 'ProductRenamed'),
            ActivityMother::record(event: 'ProductCreated'),
            ActivityMother::record(event: 'ProductRenamed'),
            ActivityMother::record(event: 'OrderPlaced'),
        ));

        self::assertSame(['OrderPlaced', 'ProductCreated', 'ProductRenamed'], $handler(new ListActivityEvents()));
    }

    public function testReturnsNoEventWhenTheLogIsEmpty(): void
    {
        self::assertSame([], new ListActivityEventsHandler(new InMemoryActivityRepository())(new ListActivityEvents()));
    }
}
