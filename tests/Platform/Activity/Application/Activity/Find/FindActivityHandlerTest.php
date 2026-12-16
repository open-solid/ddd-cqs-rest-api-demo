<?php

namespace App\Tests\Platform\Activity\Application\Activity\Find;

use App\Platform\Activity\Application\Activity\Find\FindActivity;
use App\Platform\Activity\Application\Activity\Find\FindActivityHandler;
use App\Platform\Activity\Domain\Error\ActivityNotFound;
use App\Tests\Platform\Activity\Domain\Model\ActivityMother;
use App\Tests\Platform\Activity\Domain\Repository\InMemoryActivityRepository;
use PHPUnit\Framework\TestCase;

final class FindActivityHandlerTest extends TestCase
{
    public function testReturnsTheActivityOfTheId(): void
    {
        $activity = ActivityMother::record(event: 'ProductRenamed', payload: ['name' => 'Mouse']);
        $handler = new FindActivityHandler(new InMemoryActivityRepository(ActivityMother::record(), $activity));

        self::assertSame($activity, $handler(new FindActivity($activity->id)));
    }

    public function testAnActivityThatTheLogDoesNotHaveIsNotFound(): void
    {
        $id = ActivityMother::id();
        $handler = new FindActivityHandler(new InMemoryActivityRepository(ActivityMother::record()));

        $this->expectExceptionObject(ActivityNotFound::withId($id));

        $handler(new FindActivity($id));
    }
}
