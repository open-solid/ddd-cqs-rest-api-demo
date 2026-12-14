<?php

namespace App\Tests\Store\Product\Application\Product\Delete;

use App\Store\Product\Application\Product\Delete\DeleteProduct;
use App\Store\Product\Application\Product\Delete\DeleteProductHandler;
use App\Store\Product\Application\Product\Find\ProductFinder;
use App\Store\Product\Domain\Error\ProductNotFound;
use App\Store\Product\Domain\Model\ProductId;
use App\Tests\Store\Product\Domain\Model\ProductMother;
use App\Tests\Store\Product\Domain\Repository\InMemoryProductRepository;
use PHPUnit\Framework\TestCase;

final class DeleteProductHandlerTest extends TestCase
{
    public function testRemovesTheProductFromTheRepository(): void
    {
        $product = ProductMother::create();
        $other = ProductMother::create();
        $products = new InMemoryProductRepository($product, $other);
        $handler = new DeleteProductHandler(new ProductFinder($products), $products);

        $handler(new DeleteProduct($product->id));

        self::assertNull($products->ofId($product->id));
        self::assertSame($other, $products->ofId($other->id));
    }

    public function testThrowsWhenTheProductDoesNotExist(): void
    {
        $products = new InMemoryProductRepository();
        $handler = new DeleteProductHandler(new ProductFinder($products), $products);

        $this->expectException(ProductNotFound::class);

        $handler(new DeleteProduct(ProductId::generate()));
    }
}
