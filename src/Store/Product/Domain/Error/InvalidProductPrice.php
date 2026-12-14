<?php

namespace App\Store\Product\Domain\Error;

use OpenSolid\Core\Domain\Error\InvariantViolation;

final class InvalidProductPrice extends InvariantViolation
{
    public static function negativeAmount(): self
    {
        return self::create('The price amount cannot be negative.');
    }
}
