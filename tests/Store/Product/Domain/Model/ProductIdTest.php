<?php

namespace App\Tests\Store\Product\Domain\Model;

use App\Store\Product\Domain\Model\ProductId;
use PHPUnit\Framework\TestCase;

final class ProductIdTest extends TestCase
{
    public function testEqualsAnIdWithTheSameValue(): void
    {
        $id = ProductId::generate();

        self::assertTrue($id->equals(new ProductId($id->value)));
    }

    public function testDoesNotEqualAnIdWithADifferentValue(): void
    {
        self::assertFalse(ProductId::generate()->equals(ProductId::generate()));
    }
}
