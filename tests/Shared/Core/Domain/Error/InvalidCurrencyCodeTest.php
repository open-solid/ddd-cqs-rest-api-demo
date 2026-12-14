<?php

namespace App\Tests\Shared\Core\Domain\Error;

use App\Shared\Core\Domain\Error\InvalidCurrencyCode;
use OpenSolid\Core\Domain\Error\InvariantViolation;
use PHPUnit\Framework\TestCase;

final class InvalidCurrencyCodeTest extends TestCase
{
    public function testNotIso4217(): void
    {
        $error = InvalidCurrencyCode::notIso4217('usd');

        self::assertInstanceOf(InvariantViolation::class, $error);
        self::assertSame('The currency code "usd" is not a valid ISO 4217 code.', $error->getMessage());
    }
}
