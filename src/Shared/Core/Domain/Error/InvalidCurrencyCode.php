<?php

namespace App\Shared\Core\Domain\Error;

use OpenSolid\Core\Domain\Error\InvariantViolation;

final class InvalidCurrencyCode extends InvariantViolation
{
    public static function notIso4217(string $value): self
    {
        return self::create(sprintf('The currency code "%s" is not a valid ISO 4217 code.', $value));
    }
}
