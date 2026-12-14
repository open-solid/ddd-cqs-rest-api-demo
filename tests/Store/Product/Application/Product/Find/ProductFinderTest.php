<?php

namespace App\Tests\Store\Product\Application\Product\Find;

use App\Store\Product\Application\Product\Find\ProductFinder;
use App\Store\Product\Domain\Error\ProductNotFound;
use App\Store\Product\Domain\Model\ProductId;
use App\Tests\Store\Product\Domain\Model\ProductMother;
use App\Tests\Store\Product\Domain\Repository\InMemoryProductRepository;
use PHPUnit\Framework\TestCase;

final class ProductFinderTest extends TestCase
{
    public function testReturnsTheProduct(): void
    {
        $product = ProductMother::create();
        $finder = new ProductFinder(new InMemoryProductRepository(ProductMother::create(), $product));

        self::assertSame($product, $finder->find(new ProductId($product->id->value)));
    }

    public function testThrowsWhenTheProductDoesNotExist(): void
    {
        $finder = new ProductFinder(new InMemoryProductRepository(ProductMother::create()));
        $id = ProductId::generate();

        $this->expectException(ProductNotFound::class);
        $this->expectExceptionMessage(sprintf('The product "%s" was not found.', $id->value));

        $finder->find($id);
    }
}
