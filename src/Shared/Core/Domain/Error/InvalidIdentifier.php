<?php

namespace App\Shared\Core\Domain\Error;

use OpenSolid\Core\Domain\Error\InvariantViolation;

final class InvalidIdentifier extends InvariantViolation
{
    public static function notUuid(string $value): self
    {
        return self::create(sprintf('The identifier "%s" is not a valid UUID.', $value));
    }
}
