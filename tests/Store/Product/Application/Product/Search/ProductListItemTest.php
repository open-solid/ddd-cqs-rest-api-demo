<?php

namespace App\Tests\Store\Product\Application\Product\Search;

use App\Store\Product\Application\Product\Search\ProductListItem;
use App\Tests\Store\Product\Domain\Model\ProductMother;
use PHPUnit\Framework\TestCase;

final class ProductListItemTest extends TestCase
{
    public function testCreatesAListItemFromAProduct(): void
    {
        $product = ProductMother::create(name: 'Keyboard', amount: 4999, currency: 'EUR');

        $item = ProductListItem::from($product);

        self::assertSame($product->id->value, $item->id);
        self::assertSame('Keyboard', $item->name);
        self::assertSame(4999, $item->amount);
        self::assertSame('EUR', $item->currency);
        self::assertSame($product->createdAt, $item->createdAt);
    }
}
