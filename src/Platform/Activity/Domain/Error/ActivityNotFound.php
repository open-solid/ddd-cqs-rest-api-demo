<?php

namespace App\Platform\Activity\Domain\Error;

use OpenSolid\Core\Domain\Error\EntityNotFound;

final class ActivityNotFound extends EntityNotFound
{
    public static function withId(string $id): self
    {
        return self::create(sprintf('The activity "%s" was not found.', $id));
    }
}
