<?php

namespace Api\Tests\Presentation\Product;

use Api\Presentation\Product\ProductResponse;
use App\Store\Product\Application\Product\Search\ProductListItem;
use App\Tests\Store\Product\Domain\Model\ProductMother;
use PHPUnit\Framework\TestCase;

final class ProductResponseTest extends TestCase
{
    public function testCreatesAResponseFromAProduct(): void
    {
        $product = ProductMother::create(name: 'Keyboard', amount: 4999, currency: 'EUR');

        $response = ProductResponse::fromProduct($product);

        self::assertSame($product->id->value, $response->id);
        self::assertSame('Keyboard', $response->name);
        self::assertSame(4999, $response->amount);
        self::assertSame('EUR', $response->currency);
        self::assertSame($product->createdAt, $response->createdAt);
    }

    public function testCreatesAResponseFromAListItem(): void
    {
        $item = ProductListItem::from(ProductMother::create(name: 'Mouse', amount: 1950, currency: 'USD'));

        $response = ProductResponse::fromListItem($item);

        self::assertSame($item->id, $response->id);
        self::assertSame('Mouse', $response->name);
        self::assertSame(1950, $response->amount);
        self::assertSame('USD', $response->currency);
        self::assertSame($item->createdAt, $response->createdAt);
    }
}
