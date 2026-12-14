<?php

namespace App\Store\Product\Domain\Error;

use OpenSolid\Core\Domain\Error\InvariantViolation;

final class InvalidProductName extends InvariantViolation
{
    public static function empty(): self
    {
        return self::create('The product name cannot be empty.');
    }

    public static function tooLong(int $maxLength): self
    {
        return self::create(sprintf('The product name cannot be longer than %d characters.', $maxLength));
    }
}
