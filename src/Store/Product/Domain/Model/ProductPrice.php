<?php

namespace App\Store\Product\Domain\Model;

use App\Store\Product\Domain\Error\InvalidProductPrice;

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
            throw InvalidProductPrice::negativeAmount();
        }

        if (!preg_match('/^[A-Z]{3}$/D', $currency)) {
            throw InvalidProductPrice::invalidCurrency($currency);
        }
    }

    public function equals(self $other): bool
    {
        return $this->amount === $other->amount && $this->currency === $other->currency;
    }
}
