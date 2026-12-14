<?php

namespace App\Tests\Store\Product\Domain\Error;

use App\Store\Product\Domain\Error\InvalidProductName;
use OpenSolid\Core\Domain\Error\InvariantViolation;
use PHPUnit\Framework\TestCase;

final class InvalidProductNameTest extends TestCase
{
    public function testEmpty(): void
    {
        $error = InvalidProductName::empty();

        self::assertInstanceOf(InvariantViolation::class, $error);
        self::assertSame('The product name cannot be empty.', $error->getMessage());
    }

    public function testTooLong(): void
    {
        $error = InvalidProductName::tooLong(255);

        self::assertInstanceOf(InvariantViolation::class, $error);
        self::assertSame('The product name cannot be longer than 255 characters.', $error->getMessage());
    }
}
