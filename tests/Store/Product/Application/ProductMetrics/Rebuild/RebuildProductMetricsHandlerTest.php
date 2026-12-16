<?php

namespace App\Tests\Store\Product\Application\ProductMetrics\Rebuild;

use App\Shared\Core\Domain\Model\CurrencyCode;
use App\Store\Product\Application\ProductMetrics\Rebuild\RebuildProductMetrics;
use App\Store\Product\Application\ProductMetrics\Rebuild\RebuildProductMetricsHandler;
use App\Tests\Store\Product\Domain\Model\ProductMother;
use App\Tests\Store\Product\Domain\Repository\InMemoryProductMetricsRepository;
use App\Tests\Store\Product\Domain\Repository\InMemoryProductRepository;
use PHPUnit\Framework\TestCase;

final class RebuildProductMetricsHandlerTest extends TestCase
{
    public function testReplacesTheNumbersWithTheCountOfTheProducts(): void
    {
        $products = new InMemoryProductRepository(
            ProductMother::create(currency: 'USD'),
            ProductMother::create(currency: 'USD'),
            ProductMother::create(currency: 'EUR'),
        );
        // The numbers are wrong: the projection lost events.
        $metrics = new InMemoryProductMetricsRepository(['USD' => 7, 'GBP' => 4]);
        $usd = $metrics->ofCurrency(new CurrencyCode('USD'));

        new RebuildProductMetricsHandler($products, $metrics)(new RebuildProductMetrics());

        self::assertSame(['USD' => 2, 'GBP' => 0, 'EUR' => 1], $metrics->products());
        // The handler changes the metrics that exist: it does not replace them.
        self::assertSame($usd, $metrics->ofCurrency(new CurrencyCode('USD')));
    }

    public function testACatalogWithoutProductsGivesMetricsWithoutProducts(): void
    {
        $metrics = new InMemoryProductMetricsRepository(['USD' => 7, 'EUR' => -1]);

        new RebuildProductMetricsHandler(new InMemoryProductRepository(), $metrics)(new RebuildProductMetrics());

        self::assertSame(['USD' => 0, 'EUR' => 0], $metrics->products());
    }

    public function testAddsTheMetricsOfTheCurrenciesThatHaveNone(): void
    {
        $products = new InMemoryProductRepository(ProductMother::create(currency: 'JPY'));
        $metrics = new InMemoryProductMetricsRepository();

        new RebuildProductMetricsHandler($products, $metrics)(new RebuildProductMetrics());

        self::assertSame(['JPY' => 1], $metrics->products());
    }
}
