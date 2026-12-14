<?php

namespace App\Store\Product\Domain\Model;

use OpenSolid\Core\Domain\Error\InvariantViolation;

final readonly class ProductPrice
{
    /**
     * @param int    $amount   in the minor unit of the currency (cents for USD)
     * @param string $currency ISO 4217 code
     */
    public function __construct(
        public int $amount,
        public string $currency,
    ) {
        if ($amount < 0) {
            throw InvariantViolation::create('The price amount cannot be negative.');
        }

        if (!preg_match('/^[A-Z]{3}$/', $currency)) {
            throw InvariantViolation::create(sprintf('The currency "%s" is not a valid ISO 4217 code.', $currency));
        }
    }

    public function equals(self $other): bool
    {
        return $this->amount === $other->amount && $this->currency === $other->currency;
    }
}
