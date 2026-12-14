<?php

namespace App\Store\Product\Domain\Error;

use App\Store\Product\Domain\Model\ProductId;
use OpenSolid\Core\Domain\Error\EntityNotFound;

final class ProductNotFound extends EntityNotFound
{
    public static function withId(ProductId $id): self
    {
        return self::create(sprintf('The product "%s" was not found.', $id->value));
    }
}
