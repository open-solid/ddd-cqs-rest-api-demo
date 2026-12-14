<?php

namespace App\Store\Product\Domain\Model;

use App\Shared\Core\Domain\Model\StringObject;
use App\Store\Product\Domain\Error\InvalidProductName;

final readonly class ProductName extends StringObject
{
    public function __construct(string $value)
    {
        $value = trim($value);

        if ('' === $value) {
            throw InvalidProductName::empty();
        }

        if (mb_strlen($value) > 255) {
            throw InvalidProductName::tooLong(255);
        }

        parent::__construct($value);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
