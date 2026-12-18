<?php

namespace App\Tests\Store\Product\Application\Product\Search;

use App\Store\Product\Application\Product\Search\SearchProducts;
use App\Store\Product\Application\Product\Search\SearchProductsHandler;
use App\Store\Product\Application\Product\Search\ProductListItem;
use App\Store\Product\Application\Product\Search\ProductSort;
use App\Shared\Core\Domain\Model\CurrencyCode;
use App\Shared\Core\Domain\Model\Pagination;
use App\Shared\Core\Domain\Model\SearchTerm;
use App\Store\Product\Domain\Model\Product;
use App\Tests\Store\Product\Domain\Model\ProductMother;
use App\Tests\Store\Product\Domain\Repository\InMemoryProductRepository;
use OpenSolid\Core\Domain\Repository\Paginator;
use PHPUnit\Framework\TestCase;

final class SearchProductsHandlerTest extends TestCase
{
    public function testReturnsTheProductsInTheOrderOfTheirNames(): void
    {
        $handler = self::handler(
            ProductMother::create(name: 'Mouse'),
            ProductMother::create(name: 'Keyboard'),
            ProductMother::create(name: 'Monitor'),
        );

        $result = $handler(new SearchProducts());

        self::assertSame(['Keyboard', 'Monitor', 'Mouse'], self::names($result));
        self::assertSame(3, $result->getTotalItems());
    }

    public function testReturnsTheProductsInTheOtherOrderOfTheirNames(): void
    {
        $handler = self::handler(
            ProductMother::create(name: 'Mouse'),
            ProductMother::create(name: 'Keyboard'),
            ProductMother::create(name: 'Monitor'),
        );

        $result = $handler(new SearchProducts(direction: \SortDirection::Descending));

        self::assertSame(['Mouse', 'Monitor', 'Keyboard'], self::names($result));
    }

    public function testSortsTheProductsByTheirPrice(): void
    {
        $handler = self::handler(
            ProductMother::create(name: 'Mouse', amount: 1950),
            ProductMother::create(name: 'Keyboard', amount: 4999),
            ProductMother::create(name: 'Cable', amount: 500),
        );

        self::assertSame(['Cable', 'Mouse', 'Keyboard'], self::names($handler(new SearchProducts(sort: ProductSort::Price))));
        self::assertSame(
            ['Keyboard', 'Mouse', 'Cable'],
            self::names($handler(new SearchProducts(sort: ProductSort::Price, direction: \SortDirection::Descending))),
        );
    }

    public function testSortsTheProductsByTheirCurrency(): void
    {
        $handler = self::handler(
            ProductMother::create(name: 'Mouse', currency: 'USD'),
            ProductMother::create(name: 'Keyboard', currency: 'GBP'),
            ProductMother::create(name: 'Cable', currency: 'EUR'),
        );

        self::assertSame(['Cable', 'Keyboard', 'Mouse'], self::names($handler(new SearchProducts(sort: ProductSort::Currency))));
        self::assertSame(
            ['Mouse', 'Keyboard', 'Cable'],
            self::names($handler(new SearchProducts(sort: ProductSort::Currency, direction: \SortDirection::Descending))),
        );
    }

    public function testSortsTheProductsByTheTimeOfTheirCreation(): void
    {
        $handler = self::handler(
            ProductMother::create(name: 'Mouse', createdAt: '2026-01-15 11:00:00'),
            ProductMother::create(name: 'Keyboard', createdAt: '2026-01-15 12:00:00'),
            ProductMother::create(name: 'Cable', createdAt: '2026-01-15 10:00:00'),
        );

        self::assertSame(['Cable', 'Mouse', 'Keyboard'], self::names($handler(new SearchProducts(sort: ProductSort::Created))));
        self::assertSame(
            ['Keyboard', 'Mouse', 'Cable'],
            self::names($handler(new SearchProducts(sort: ProductSort::Created, direction: \SortDirection::Descending))),
        );
    }

    public function testSortsTheProductsOfAllThePages(): void
    {
        $handler = self::handler(
            ProductMother::create(name: 'A', amount: 300),
            ProductMother::create(name: 'B', amount: 100),
            ProductMother::create(name: 'C', amount: 400),
            ProductMother::create(name: 'D', amount: 200),
        );

        $result = $handler(new SearchProducts(new Pagination(2, 2), sort: ProductSort::Price));

        self::assertSame(['A', 'C'], self::names($result));
    }

    public function testMapsAProductToAListItem(): void
    {
        $product = ProductMother::create(name: 'Keyboard', amount: 4999, currency: 'EUR');
        $handler = self::handler($product);

        $items = iterator_to_array($handler(new SearchProducts()), false);

        self::assertCount(1, $items);
        self::assertSame($product->id->value, $items[0]->id);
        self::assertSame('Keyboard', $items[0]->name);
        self::assertSame(4999, $items[0]->amount);
        self::assertSame('EUR', $items[0]->currency);
        self::assertSame($product->createdAt, $items[0]->createdAt);
    }

    public function testReturnsOnlyTheProductsWithTheSearchTermInTheName(): void
    {
        $handler = self::handler(
            ProductMother::create(name: 'Keyboard'),
            ProductMother::create(name: 'Mouse'),
            ProductMother::create(name: 'Wireless Keyboard'),
        );

        $result = $handler(new SearchProducts(search: new SearchTerm('Keyboard')));

        self::assertSame(['Keyboard', 'Wireless Keyboard'], self::names($result));
        self::assertSame(2, $result->getTotalItems());
    }

    public function testReturnsOnlyTheProductsWithThePriceInTheCurrency(): void
    {
        $handler = self::handler(
            ProductMother::create(name: 'Keyboard', currency: 'USD'),
            ProductMother::create(name: 'Mouse', currency: 'EUR'),
            ProductMother::create(name: 'Monitor', currency: 'EUR'),
        );

        $result = $handler(new SearchProducts(currency: new CurrencyCode('EUR')));

        self::assertSame(['Monitor', 'Mouse'], self::names($result));
    }

    public function testAppliesTheSearchTermAndTheCurrencyTogether(): void
    {
        $handler = self::handler(
            ProductMother::create(name: 'Keyboard', currency: 'USD'),
            ProductMother::create(name: 'Wireless Keyboard', currency: 'EUR'),
            ProductMother::create(name: 'Mouse', currency: 'EUR'),
        );

        $result = $handler(new SearchProducts(search: new SearchTerm('Keyboard'), currency: new CurrencyCode('EUR')));

        self::assertSame(['Wireless Keyboard'], self::names($result));
    }

    public function testReturnsOnePageOfTheProducts(): void
    {
        $handler = self::handler(
            ProductMother::create(name: 'A'),
            ProductMother::create(name: 'B'),
            ProductMother::create(name: 'C'),
            ProductMother::create(name: 'D'),
            ProductMother::create(name: 'E'),
        );

        $result = $handler(new SearchProducts(new Pagination(2, 2)));

        self::assertSame(['C', 'D'], self::names($result));
        self::assertCount(2, $result);
        self::assertSame(2, $result->getCurrentPage());
        self::assertSame(2, $result->getItemsPerPage());
        self::assertSame(3, $result->getLastPage());
        self::assertSame(5, $result->getTotalItems());
    }

    public function testTheLastPageCanHaveFewerProducts(): void
    {
        $handler = self::handler(
            ProductMother::create(name: 'A'),
            ProductMother::create(name: 'B'),
            ProductMother::create(name: 'C'),
        );

        self::assertSame(['C'], self::names($handler(new SearchProducts(new Pagination(2, 2)))));
    }

    public function testCountsThePagesOfTheFilteredProducts(): void
    {
        $handler = self::handler(
            ProductMother::create(name: 'Keyboard 1'),
            ProductMother::create(name: 'Keyboard 2'),
            ProductMother::create(name: 'Keyboard 3'),
            ProductMother::create(name: 'Mouse'),
        );

        $result = $handler(new SearchProducts(new Pagination(1, 2), new SearchTerm('Keyboard')));

        self::assertSame(['Keyboard 1', 'Keyboard 2'], self::names($result));
        self::assertSame(3, $result->getTotalItems());
        self::assertSame(2, $result->getLastPage());
    }

    public function testReturnsAnEmptyPageAfterTheLastPage(): void
    {
        $handler = self::handler(ProductMother::create(), ProductMother::create(name: 'Mouse'));

        $result = $handler(new SearchProducts(new Pagination(5, 10)));

        self::assertCount(0, $result);
        self::assertSame(2, $result->getTotalItems());
        self::assertSame(1, $result->getLastPage());
    }

    public function testReturnsAnEmptyPageWhenNoProductMatches(): void
    {
        $handler = self::handler(ProductMother::create(name: 'Keyboard'));

        $result = $handler(new SearchProducts(search: new SearchTerm('Mouse')));

        self::assertCount(0, $result);
        self::assertSame(0, $result->getTotalItems());
        self::assertSame(1, $result->getLastPage());
    }

    public function testReturnsAnEmptyPageWhenThereAreNoProducts(): void
    {
        $result = self::handler()(new SearchProducts());

        self::assertCount(0, $result);
        self::assertSame(0, $result->getTotalItems());
    }

    private static function handler(Product ...$products): SearchProductsHandler
    {
        return new SearchProductsHandler(new InMemoryProductRepository(...$products));
    }

    /**
     * @param Paginator<ProductListItem> $result
     *
     * @return list<string>
     */
    private static function names(Paginator $result): array
    {
        return array_map(static fn (ProductListItem $item): string => $item->name, iterator_to_array($result, false));
    }
}
