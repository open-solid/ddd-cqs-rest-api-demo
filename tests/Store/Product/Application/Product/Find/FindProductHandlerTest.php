<?php

namespace App\Tests\Store\Product\Application\Product\Find;

use App\Store\Product\Application\Product\Find\FindProduct;
use App\Store\Product\Application\Product\Find\FindProductHandler;
use App\Store\Product\Application\Product\Find\ProductFinder;
use App\Store\Product\Domain\Error\ProductNotFound;
use App\Store\Product\Domain\Model\ProductId;
use App\Tests\Store\Product\Domain\Model\ProductMother;
use App\Tests\Store\Product\Domain\Repository\InMemoryProductRepository;
use PHPUnit\Framework\TestCase;

final class FindProductHandlerTest extends TestCase
{
    public function testReturnsTheProduct(): void
    {
        $product = ProductMother::create();
        $handler = new FindProductHandler(new ProductFinder(new InMemoryProductRepository($product)));

        self::assertSame($product, $handler(new FindProduct($product->id)));
    }

    public function testThrowsWhenTheProductDoesNotExist(): void
    {
        $handler = new FindProductHandler(new ProductFinder(new InMemoryProductRepository(ProductMother::create())));
        $id = ProductId::generate();

        $this->expectExceptionObject(ProductNotFound::withId($id));

        $handler(new FindProduct($id));
    }
}
