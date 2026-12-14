<?php

namespace App\Shared\Core\Domain\Error;

use OpenSolid\Core\Domain\Error\InvariantViolation;

final class InvalidPagination extends InvariantViolation
{
    public static function pageTooLow(): self
    {
        return self::create('The page number cannot be lower than 1.');
    }

    public static function sizeOutOfRange(int $maxSize): self
    {
        return self::create(sprintf('The page size must be between 1 and %d.', $maxSize));
    }
}
