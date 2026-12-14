<?php

namespace App\Shared\Core\Domain\Model;

use OpenSolid\Core\Domain\Error\InvariantViolation;
use Symfony\Component\Uid\Uuid;

abstract readonly class Identifier implements \Stringable
{
    public static function generate(): static
    {
        return new static(Uuid::v7()->toRfc4122());
    }

    final public function __construct(
        public string $value,
    ) {
        if (!Uuid::isValid($value)) {
            throw InvariantViolation::create(sprintf('The identifier "%s" is not a valid UUID.', $value));
        }
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
