<?php

namespace App\Tests\Store\Product\Application\ProductMetrics\Find;

use App\Store\Product\Application\ProductMetrics\Find\FindProductMetrics;
use App\Store\Product\Application\ProductMetrics\Find\FindProductMetricsHandler;
use App\Tests\Store\Product\Domain\Repository\InMemoryProductMetricsRepository;
use PHPUnit\Framework\TestCase;

final class FindProductMetricsHandlerTest extends TestCase
{
    public function testReturnsTheMetricsInTheOrderOfTheCurrencyCodes(): void
    {
        self::assertSame(['EUR' => 2, 'GBP' => 1, 'USD' => 3], self::find(['USD' => 3, 'GBP' => 1, 'EUR' => 2]));
    }

    public function testReturnsOnlyTheCurrenciesThatHaveProducts(): void
    {
        // A number can be zero or less for a short time, when the events of a product arrive out of order.
        self::assertSame(['USD' => 3], self::find(['USD' => 3, 'EUR' => 0, 'GBP' => -1]));
    }

    public function testReturnsNoMetricsForAnEmptyRepository(): void
    {
        self::assertSame([], self::find([]));
    }

    /**
     * @param array<string, int> $products the number of products of each currency in the repository
     *
     * @return array<string, int> the number of products of each currency in the result
     */
    private static function find(array $products): array
    {
        $handler = new FindProductMetricsHandler(new InMemoryProductMetricsRepository($products));
        $result = [];

        foreach ($handler(new FindProductMetrics()) as $metrics) {
            $result[$metrics->currency->value] = $metrics->products;
        }

        return $result;
    }
}
