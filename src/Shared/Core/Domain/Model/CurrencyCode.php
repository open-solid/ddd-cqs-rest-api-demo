<?php

namespace App\Shared\Core\Domain\Model;

use App\Shared\Core\Domain\Error\InvalidCurrencyCode;
use App\Shared\Core\Domain\Model\StringObject;

/**
 * An ISO 4217 currency code, such as USD.
 */
final readonly class CurrencyCode extends StringObject
{
    public function __construct(string $value)
    {
        if (!preg_match('/^[A-Z]{3}$/D', $value)) {
            throw InvalidCurrencyCode::notIso4217($value);
        }

        parent::__construct($value);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
