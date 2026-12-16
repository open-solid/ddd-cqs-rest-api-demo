<?php

namespace App\Tests\Store\Product\Domain\Model;

use App\Shared\Core\Domain\Model\CurrencyCode;
use App\Store\Product\Domain\Model\ProductMetrics;
use PHPUnit\Framework\TestCase;

final class ProductMetricsTest extends TestCase
{
    public function testHasNoProductsByDefault(): void
    {
        $currency = new CurrencyCode('USD');

        $metrics = new ProductMetrics($currency);

        self::assertSame($currency, $metrics->currency);
        self::assertSame(0, $metrics->products);
    }

    public function testStartsWithANumberOfProducts(): void
    {
        self::assertSame(3, new ProductMetrics(new CurrencyCode('USD'), 3)->products);
    }

    public function testIncreaseCountsOneProductMore(): void
    {
        $metrics = new ProductMetrics(new CurrencyCode('USD'), 3);

        $metrics->increase();

        self::assertSame(4, $metrics->products);
    }

    public function testDecreaseCountsOneProductLess(): void
    {
        $metrics = new ProductMetrics(new CurrencyCode('USD'), 3);

        $metrics->decrease();

        self::assertSame(2, $metrics->products);
    }

    public function testKeepsANegativeNumberUntilTheLateEventArrives(): void
    {
        // The event of the deletion arrives before the event of the creation.
        $metrics = new ProductMetrics(new CurrencyCode('USD'));

        $metrics->decrease();
        self::assertSame(-1, $metrics->products);

        $metrics->increase();
        self::assertSame(0, $metrics->products);
    }

    public function testRecountReplacesTheNumber(): void
    {
        $metrics = new ProductMetrics(new CurrencyCode('USD'), 7);

        $metrics->recount(2);

        self::assertSame(2, $metrics->products);
    }
}
