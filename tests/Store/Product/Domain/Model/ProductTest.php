<?php

namespace App\Tests\Store\Product\Domain\Model;

use App\Shared\Core\Domain\Model\CurrencyCode;
use App\Store\Product\Domain\Error\InvalidProductName;
use App\Store\Product\Domain\Error\InvalidProductPrice;
use App\Store\Product\Domain\Event\ProductCreated;
use App\Store\Product\Domain\Event\ProductDeleted;
use App\Store\Product\Domain\Event\ProductPriceChanged;
use App\Store\Product\Domain\Event\ProductRenamed;
use App\Store\Product\Domain\Model\Product;
use App\Store\Product\Domain\Model\ProductId;
use App\Store\Product\Domain\Model\ProductName;
use App\Store\Product\Domain\Model\ProductPrice;
use App\Store\Product\Domain\Model\Props\CreateProductProps;
use PHPUnit\Framework\TestCase;

final class ProductTest extends TestCase
{
    public function testCreateSetsTheProperties(): void
    {
        $id = ProductId::generate();
        $name = new ProductName('Keyboard');
        $price = new ProductPrice(4999, new CurrencyCode('USD'));

        $before = new \DateTimeImmutable();
        $product = Product::create(new CreateProductProps($id, $name, $price));
        $after = new \DateTimeImmutable();

        self::assertSame($id, $product->id);
        self::assertSame($name, $product->name);
        self::assertSame($price, $product->price);
        self::assertGreaterThanOrEqual($before, $product->createdAt);
        self::assertLessThanOrEqual($after, $product->createdAt);
    }

    public function testCreateRecordsProductCreated(): void
    {
        $id = ProductId::generate();

        $product = ProductMother::create(id: $id, name: 'Keyboard', amount: 4999, currency: 'USD', pullEvents: false);

        $events = $product->pullDomainEvents();
        self::assertCount(1, $events);
        self::assertInstanceOf(ProductCreated::class, $events[0]);
        self::assertSame($id->value, $events[0]->aggregateId);
        self::assertSame('Keyboard', $events[0]->name);
        self::assertSame(4999, $events[0]->amount);
        self::assertSame('USD', $events[0]->currency);
    }

    public function testPullDomainEventsRemovesTheRecordedEvents(): void
    {
        $product = ProductMother::create(pullEvents: false);

        $product->pullDomainEvents();

        self::assertSame([], $product->pullDomainEvents());
    }

    public function testRenameChangesTheNameAndRecordsProductRenamed(): void
    {
        $product = ProductMother::create(name: 'Keyboard');
        $name = new ProductName('Mouse');

        $product->rename($name);

        self::assertSame($name, $product->name);
        $events = $product->pullDomainEvents();
        self::assertCount(1, $events);
        self::assertInstanceOf(ProductRenamed::class, $events[0]);
        self::assertSame($product->id->value, $events[0]->aggregateId);
        self::assertSame('Mouse', $events[0]->name);
    }

    public function testRenameWithTheSameNameRecordsNoEvent(): void
    {
        $product = ProductMother::create(name: 'Keyboard');
        $name = $product->name;

        $product->rename(new ProductName('Keyboard'));

        self::assertSame($name, $product->name);
        self::assertSame([], $product->pullDomainEvents());
    }

    public function testAnInvalidNameDoesNotChangeTheProduct(): void
    {
        $product = ProductMother::create(name: 'Keyboard');
        $name = $product->name;

        try {
            $product->rename(new ProductName(''));
            self::fail('The product accepted an empty name.');
        } catch (InvalidProductName $error) {
            self::assertEquals(InvalidProductName::empty(), $error);
        }

        self::assertSame($name, $product->name);
        self::assertSame([], $product->pullDomainEvents());
    }

    public function testAnInvalidPriceDoesNotChangeTheProduct(): void
    {
        $product = ProductMother::create(amount: 4999, currency: 'USD');
        $price = $product->price;

        try {
            $product->changePrice(new ProductPrice(-1, new CurrencyCode('USD')));
            self::fail('The product accepted a negative price.');
        } catch (InvalidProductPrice $error) {
            self::assertEquals(InvalidProductPrice::negativeAmount(), $error);
        }

        self::assertSame($price, $product->price);
        self::assertSame([], $product->pullDomainEvents());
    }

    public function testChangePriceChangesThePriceAndRecordsProductPriceChanged(): void
    {
        $product = ProductMother::create(amount: 4999, currency: 'USD');
        $price = new ProductPrice(5999, new CurrencyCode('EUR'));

        $product->changePrice($price);

        self::assertSame($price, $product->price);
        $events = $product->pullDomainEvents();
        self::assertCount(1, $events);
        self::assertInstanceOf(ProductPriceChanged::class, $events[0]);
        self::assertSame($product->id->value, $events[0]->aggregateId);
        self::assertSame(5999, $events[0]->amount);
        self::assertSame('EUR', $events[0]->currency);
        self::assertSame(4999, $events[0]->previousAmount);
        self::assertSame('USD', $events[0]->previousCurrency);
    }

    public function testChangePriceWithTheSamePriceRecordsNoEvent(): void
    {
        $product = ProductMother::create(amount: 4999, currency: 'USD');
        $price = $product->price;

        $product->changePrice(new ProductPrice(4999, new CurrencyCode('USD')));

        self::assertSame($price, $product->price);
        self::assertSame([], $product->pullDomainEvents());
    }

    public function testDeleteRecordsProductDeletedWithThePrice(): void
    {
        $product = ProductMother::create(amount: 4999, currency: 'USD');

        $product->delete();

        $events = $product->pullDomainEvents();
        self::assertCount(1, $events);
        self::assertInstanceOf(ProductDeleted::class, $events[0]);
        self::assertSame($product->id->value, $events[0]->aggregateId);
        self::assertSame(4999, $events[0]->amount);
        self::assertSame('USD', $events[0]->currency);
    }
}
