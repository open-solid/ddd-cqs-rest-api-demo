<?php

namespace App\Tests\Store\Product\Application\Product\Search;

use App\Store\Product\Application\Product\Search\SearchProducts;
use App\Store\Product\Application\Product\Search\SearchProductsHandler;
use App\Tests\Store\Product\Domain\Model\ProductMother;
use App\Tests\Store\Product\Domain\Repository\InMemoryProductRepository;
use PHPUnit\Framework\TestCase;

final class SearchProductsHandlerTest extends TestCase
{
    public function testReturnsAllTheProducts(): void
    {
        $keyboard = ProductMother::create(name: 'Keyboard');
        $mouse = ProductMother::create(name: 'Mouse');
        $handler = new SearchProductsHandler(new InMemoryProductRepository($keyboard, $mouse));

        $result = $handler(new SearchProducts());

        self::assertSame([$keyboard, $mouse], $result->toArray());
    }

    public function testReturnsAnEmptyCollectionWhenThereAreNoProducts(): void
    {
        $handler = new SearchProductsHandler(new InMemoryProductRepository());

        self::assertCount(0, $handler(new SearchProducts()));
    }
}
