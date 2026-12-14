<?php

namespace App\Store\Product\Domain\Model;

use App\Shared\Core\Domain\Model\CurrencyCode;
use App\Store\Product\Domain\Error\InvalidProductPrice;

final readonly class ProductPrice
{
    /**
     * @param int $amount in the minor unit of the currency (cents for USD)
     */
    public function __construct(
        public int $amount,
        public CurrencyCode $currency,
    ) {
        if ($amount < 0) {
            throw InvalidProductPrice::negativeAmount();
        }
    }

    public function equals(self $other): bool
    {
        return $this->amount === $other->amount && $this->currency->equals($other->currency);
    }
}
