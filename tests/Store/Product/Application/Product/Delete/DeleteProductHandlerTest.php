<?php

namespace App\Tests\Store\Product\Application\Product\Delete;

use App\Store\Product\Application\Product\Delete\DeleteProduct;
use App\Store\Product\Application\Product\Delete\DeleteProductHandler;
use App\Store\Product\Application\Product\Find\ProductFinder;
use App\Store\Product\Domain\Error\ProductNotFound;
use App\Store\Product\Domain\Event\ProductDeleted;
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

    public function testKeepsTheProductDeletedEventForTheCommandBus(): void
    {
        $product = ProductMother::create();
        $products = new InMemoryProductRepository($product);
        $handler = new DeleteProductHandler(new ProductFinder($products), $products);

        $handler(new DeleteProduct($product->id));

        $events = $product->pullDomainEvents();
        self::assertCount(1, $events);
        self::assertInstanceOf(ProductDeleted::class, $events[0]);
    }

    public function testThrowsWhenTheProductDoesNotExist(): void
    {
        $other = ProductMother::create();
        $products = new InMemoryProductRepository($other);
        $handler = new DeleteProductHandler(new ProductFinder($products), $products);
        $id = ProductId::generate();

        try {
            $handler(new DeleteProduct($id));
            self::fail('The handler deleted a product that does not exist.');
        } catch (ProductNotFound $error) {
            self::assertEquals(ProductNotFound::withId($id), $error);
        }

        self::assertSame($other, $products->ofId($other->id));
        self::assertSame([], $other->pullDomainEvents());
    }

    public function testThrowsWhenTheProductWasDeletedBefore(): void
    {
        $product = ProductMother::create();
        $products = new InMemoryProductRepository($product);
        $handler = new DeleteProductHandler(new ProductFinder($products), $products);
        $handler(new DeleteProduct($product->id));

        $this->expectExceptionObject(ProductNotFound::withId($product->id));

        $handler(new DeleteProduct($product->id));
    }
}
