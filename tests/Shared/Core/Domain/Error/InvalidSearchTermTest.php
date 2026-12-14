<?php

namespace App\Tests\Shared\Core\Domain\Error;

use App\Shared\Core\Domain\Error\InvalidSearchTerm;
use OpenSolid\Core\Domain\Error\InvariantViolation;
use PHPUnit\Framework\TestCase;

final class InvalidSearchTermTest extends TestCase
{
    public function testEmpty(): void
    {
        $error = InvalidSearchTerm::empty();

        self::assertInstanceOf(InvariantViolation::class, $error);
        self::assertSame('The search term cannot be empty.', $error->getMessage());
    }

    public function testTooLong(): void
    {
        $error = InvalidSearchTerm::tooLong(100);

        self::assertInstanceOf(InvariantViolation::class, $error);
        self::assertSame('The search term cannot be longer than 100 characters.', $error->getMessage());
    }
}
