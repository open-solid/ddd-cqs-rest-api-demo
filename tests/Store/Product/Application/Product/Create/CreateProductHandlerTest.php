<?php

namespace App\Tests\Store\Product\Application\Product\Create;

use App\Shared\Core\Domain\Model\CurrencyCode;
use App\Store\Product\Application\Product\Create\CreateProduct;
use App\Store\Product\Application\Product\Create\CreateProductHandler;
use App\Store\Product\Domain\Event\ProductCreated;
use App\Store\Product\Domain\Model\ProductName;
use App\Store\Product\Domain\Model\ProductPrice;
use App\Tests\Store\Product\Domain\Repository\InMemoryProductRepository;
use PHPUnit\Framework\TestCase;

final class CreateProductHandlerTest extends TestCase
{
    public function testCreatesTheProductAndAddsItToTheRepository(): void
    {
        $products = new InMemoryProductRepository();
        $handler = new CreateProductHandler($products);
        $name = new ProductName('Keyboard');
        $price = new ProductPrice(4999, new CurrencyCode('USD'));

        $product = $handler(new CreateProduct($name, $price));

        self::assertSame($name, $product->name);
        self::assertSame($price, $product->price);
        self::assertSame($product, $products->ofId($product->id));
    }

    public function testGivesEachProductADifferentId(): void
    {
        $handler = new CreateProductHandler(new InMemoryProductRepository());
        $command = new CreateProduct(new ProductName('Keyboard'), new ProductPrice(4999, new CurrencyCode('USD')));

        self::assertFalse($handler($command)->id->equals($handler($command)->id));
    }

    public function testKeepsTheProductCreatedEventForTheCommandBus(): void
    {
        $handler = new CreateProductHandler(new InMemoryProductRepository());

        $product = $handler(new CreateProduct(new ProductName('Keyboard'), new ProductPrice(4999, new CurrencyCode('USD'))));

        $events = $product->pullDomainEvents();
        self::assertCount(1, $events);
        self::assertInstanceOf(ProductCreated::class, $events[0]);
    }
}
