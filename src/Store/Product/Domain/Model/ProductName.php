<?php

namespace App\Store\Product\Domain\Model;

use App\Shared\Core\Domain\Model\StringObject;
use OpenSolid\Core\Domain\Error\InvariantViolation;

final readonly class ProductName extends StringObject
{
    public function __construct(string $value)
    {
        $value = trim($value);

        if ('' === $value) {
            throw InvariantViolation::create('The product name cannot be empty.');
        }

        if (mb_strlen($value) > 255) {
            throw InvariantViolation::create('The product name cannot be longer than 255 characters.');
        }

        parent::__construct($value);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
