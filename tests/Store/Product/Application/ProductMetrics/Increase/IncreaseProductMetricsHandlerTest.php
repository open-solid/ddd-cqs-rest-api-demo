<?php

namespace App\Tests\Store\Product\Application\ProductMetrics\Increase;

use App\Shared\Core\Domain\Model\CurrencyCode;
use App\Store\Product\Application\ProductMetrics\Increase\IncreaseProductMetrics;
use App\Store\Product\Application\ProductMetrics\Increase\IncreaseProductMetricsHandler;
use App\Tests\Store\Product\Domain\Repository\InMemoryProductMetricsRepository;
use PHPUnit\Framework\TestCase;

final class IncreaseProductMetricsHandlerTest extends TestCase
{
    public function testCountsOneProductMoreInTheCurrency(): void
    {
        $metrics = new InMemoryProductMetricsRepository(['USD' => 2, 'EUR' => 1]);

        new IncreaseProductMetricsHandler($metrics)(new IncreaseProductMetrics(new CurrencyCode('USD')));

        self::assertSame(['USD' => 3, 'EUR' => 1], $metrics->products());
    }

    public function testAddsTheMetricsOfACurrencyThatHasNone(): void
    {
        $metrics = new InMemoryProductMetricsRepository(['USD' => 2]);

        new IncreaseProductMetricsHandler($metrics)(new IncreaseProductMetrics(new CurrencyCode('GBP')));

        self::assertSame(['USD' => 2, 'GBP' => 1], $metrics->products());
    }

    public function testCorrectsANegativeNumberWhenTheLateEventArrives(): void
    {
        // The event of the deletion arrived before the event of the creation.
        $metrics = new InMemoryProductMetricsRepository(['USD' => -1]);

        new IncreaseProductMetricsHandler($metrics)(new IncreaseProductMetrics(new CurrencyCode('USD')));

        self::assertSame(['USD' => 0], $metrics->products());
    }
}
