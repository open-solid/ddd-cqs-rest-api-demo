<?php

namespace App\Tests\Store\Product\Domain\Error;

use App\Store\Product\Domain\Error\ProductNotFound;
use App\Store\Product\Domain\Model\ProductId;
use OpenSolid\Core\Domain\Error\EntityNotFound;
use PHPUnit\Framework\TestCase;

final class ProductNotFoundTest extends TestCase
{
    public function testWithId(): void
    {
        $error = ProductNotFound::withId(new ProductId('0197a5d6-3c5e-7b3a-9c41-2f6d8e4b1a70'));

        self::assertInstanceOf(EntityNotFound::class, $error);
        self::assertSame('The product "0197a5d6-3c5e-7b3a-9c41-2f6d8e4b1a70" was not found.', $error->getMessage());
    }
}
