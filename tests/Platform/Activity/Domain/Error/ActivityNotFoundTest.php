<?php

namespace App\Tests\Platform\Activity\Domain\Error;

use App\Platform\Activity\Domain\Error\ActivityNotFound;
use OpenSolid\Core\Domain\Error\EntityNotFound;
use PHPUnit\Framework\TestCase;

final class ActivityNotFoundTest extends TestCase
{
    public function testWithId(): void
    {
        $error = ActivityNotFound::withId('0197a5d6-3c5e-7b3a-9c41-2f6d8e4b1a70');

        self::assertInstanceOf(EntityNotFound::class, $error);
        self::assertSame('The activity "0197a5d6-3c5e-7b3a-9c41-2f6d8e4b1a70" was not found.', $error->getMessage());
    }
}
