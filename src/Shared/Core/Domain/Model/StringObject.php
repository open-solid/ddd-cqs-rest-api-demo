<?php

namespace App\Shared\Core\Domain\Model;

/**
 * A child class that overrides the constructor must keep the single string
 * argument, because the Doctrine type creates the object from the column value.
 */
abstract readonly class StringObject implements \Stringable
{
    public function __construct(
        public string $value,
    ) {
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
