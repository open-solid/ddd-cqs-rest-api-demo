<?php

namespace App\Store\Product\Domain\Model;

use App\Shared\Core\Domain\Model\Identifier;

final readonly class ProductId extends Identifier
{
    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
