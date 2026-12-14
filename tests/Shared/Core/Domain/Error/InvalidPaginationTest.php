<?php

namespace App\Tests\Shared\Core\Domain\Error;

use App\Shared\Core\Domain\Error\InvalidPagination;
use OpenSolid\Core\Domain\Error\InvariantViolation;
use PHPUnit\Framework\TestCase;

final class InvalidPaginationTest extends TestCase
{
    public function testPageTooLow(): void
    {
        $error = InvalidPagination::pageTooLow();

        self::assertInstanceOf(InvariantViolation::class, $error);
        self::assertSame('The page number cannot be lower than 1.', $error->getMessage());
    }

    public function testSizeOutOfRange(): void
    {
        $error = InvalidPagination::sizeOutOfRange(100);

        self::assertInstanceOf(InvariantViolation::class, $error);
        self::assertSame('The page size must be between 1 and 100.', $error->getMessage());
    }
}
