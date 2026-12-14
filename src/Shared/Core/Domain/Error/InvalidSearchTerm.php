<?php

namespace App\Shared\Core\Domain\Error;

use OpenSolid\Core\Domain\Error\InvariantViolation;

final class InvalidSearchTerm extends InvariantViolation
{
    public static function empty(): self
    {
        return self::create('The search term cannot be empty.');
    }

    public static function tooLong(int $maxLength): self
    {
        return self::create(sprintf('The search term cannot be longer than %d characters.', $maxLength));
    }
}
