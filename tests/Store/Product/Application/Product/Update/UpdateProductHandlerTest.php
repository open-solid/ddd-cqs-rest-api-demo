<?php

namespace App\Tests\Store\Product\Application\Product\Update;

use App\Shared\Core\Domain\Model\CurrencyCode;
use App\Store\Product\Application\Product\Find\ProductFinder;
use App\Store\Product\Application\Product\Update\UpdateProduct;
use App\Store\Product\Application\Product\Update\UpdateProductHandler;
use App\Store\Product\Domain\Error\ProductNotFound;
use App\Store\Product\Domain\Event\ProductPriceChanged;
use App\Store\Product\Domain\Event\ProductRenamed;
use App\Store\Product\Domain\Model\ProductId;
use App\Store\Product\Domain\Model\ProductName;
use App\Store\Product\Domain\Model\ProductPrice;
use App\Tests\Store\Product\Domain\Model\ProductMother;
use App\Tests\Store\Product\Domain\Repository\InMemoryProductRepository;
use PHPUnit\Framework\TestCase;

final class UpdateProductHandlerTest extends TestCase
{
    public function testRenamesTheProductAndChangesThePrice(): void
    {
        $product = ProductMother::create(name: 'Keyboard', amount: 4999, currency: 'USD');
        $handler = new UpdateProductHandler(new ProductFinder(new InMemoryProductRepository($product)));
        $name = new ProductName('Mouse');
        $price = new ProductPrice(1999, new CurrencyCode('EUR'));

        $result = $handler(new UpdateProduct($product->id, $name, $price));

        self::assertSame($product, $result);
        self::assertSame($name, $product->name);
        self::assertSame($price, $product->price);
        self::assertSame(
            [ProductRenamed::class, ProductPriceChanged::class],
            array_map(get_class(...), $product->pullDomainEvents()),
        );
    }

    public function testRecordsOnlyTheEventOfTheValueThatChanged(): void
    {
        $product = ProductMother::create(name: 'Keyboard', amount: 4999, currency: 'USD');
        $handler = new UpdateProductHandler(new ProductFinder(new InMemoryProductRepository($product)));

        $handler(new UpdateProduct($product->id, new ProductName('Keyboard'), new ProductPrice(1999, new CurrencyCode('USD'))));

        $events = $product->pullDomainEvents();
        self::assertCount(1, $events);
        self::assertInstanceOf(ProductPriceChanged::class, $events[0]);
    }

    public function testRecordsNoEventWhenNothingChanges(): void
    {
        $product = ProductMother::create(name: 'Keyboard', amount: 4999, currency: 'USD');
        $handler = new UpdateProductHandler(new ProductFinder(new InMemoryProductRepository($product)));

        $handler(new UpdateProduct($product->id, new ProductName('Keyboard'), new ProductPrice(4999, new CurrencyCode('USD'))));

        self::assertSame([], $product->pullDomainEvents());
    }

    public function testThrowsWhenTheProductDoesNotExist(): void
    {
        $other = ProductMother::create(name: 'Keyboard', amount: 4999, currency: 'USD');
        $handler = new UpdateProductHandler(new ProductFinder(new InMemoryProductRepository($other)));
        $id = ProductId::generate();

        try {
            $handler(new UpdateProduct($id, new ProductName('Mouse'), new ProductPrice(1999, new CurrencyCode('EUR'))));
            self::fail('The handler updated a product that does not exist.');
        } catch (ProductNotFound $error) {
            self::assertEquals(ProductNotFound::withId($id), $error);
        }

        self::assertSame('Keyboard', $other->name->value);
        self::assertSame(4999, $other->price->amount);
        self::assertSame([], $other->pullDomainEvents());
    }
}
