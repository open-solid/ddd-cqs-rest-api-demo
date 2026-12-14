<?php

namespace App\Tests\Store\Product\Domain\Error;

use App\Store\Product\Domain\Error\InvalidProductPrice;
use OpenSolid\Core\Domain\Error\InvariantViolation;
use PHPUnit\Framework\TestCase;

final class InvalidProductPriceTest extends TestCase
{
    public function testNegativeAmount(): void
    {
        $error = InvalidProductPrice::negativeAmount();

        self::assertInstanceOf(InvariantViolation::class, $error);
        self::assertSame('The price amount cannot be negative.', $error->getMessage());
    }

    public function testInvalidCurrency(): void
    {
        $error = InvalidProductPrice::invalidCurrency('usd');

        self::assertInstanceOf(InvariantViolation::class, $error);
        self::assertSame('The currency "usd" is not a valid ISO 4217 code.', $error->getMessage());
    }
}
