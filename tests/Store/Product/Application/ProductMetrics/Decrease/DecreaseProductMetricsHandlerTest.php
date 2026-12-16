<?php

namespace App\Tests\Store\Product\Application\ProductMetrics\Decrease;

use App\Shared\Core\Domain\Model\CurrencyCode;
use App\Store\Product\Application\ProductMetrics\Decrease\DecreaseProductMetrics;
use App\Store\Product\Application\ProductMetrics\Decrease\DecreaseProductMetricsHandler;
use App\Tests\Store\Product\Domain\Repository\InMemoryProductMetricsRepository;
use PHPUnit\Framework\TestCase;

final class DecreaseProductMetricsHandlerTest extends TestCase
{
    public function testCountsOneProductLessInTheCurrency(): void
    {
        $metrics = new InMemoryProductMetricsRepository(['USD' => 2, 'EUR' => 1]);

        new DecreaseProductMetricsHandler($metrics)(new DecreaseProductMetrics(new CurrencyCode('USD')));

        self::assertSame(['USD' => 1, 'EUR' => 1], $metrics->products());
    }

    public function testKeepsTheMetricsOfACurrencyWithoutProducts(): void
    {
        $metrics = new InMemoryProductMetricsRepository(['USD' => 2, 'EUR' => 1]);

        new DecreaseProductMetricsHandler($metrics)(new DecreaseProductMetrics(new CurrencyCode('EUR')));

        self::assertSame(['USD' => 2, 'EUR' => 0], $metrics->products());
    }

    public function testAddsNegativeMetricsWhenTheEventOfTheCreationIsLate(): void
    {
        // The event of the deletion arrives before the event of the creation.
        $metrics = new InMemoryProductMetricsRepository(['USD' => 2]);

        new DecreaseProductMetricsHandler($metrics)(new DecreaseProductMetrics(new CurrencyCode('GBP')));

        self::assertSame(['USD' => 2, 'GBP' => -1], $metrics->products());
    }
}
