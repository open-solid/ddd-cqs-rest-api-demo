<?php

namespace App\Tests\Store\Product\Domain\Repository;

use App\Shared\Core\Domain\Model\CurrencyCode;
use App\Store\Product\Domain\Model\ProductMetrics;
use App\Store\Product\Domain\Repository\ProductMetricsRepository;
use Doctrine\Common\Collections\Criteria;
use OpenSolid\Core\Domain\Repository\Collection;
use OpenSolid\Core\Domain\Repository\InMemoryCollection;

/**
 * Replaces the Doctrine repository in the unit tests.
 */
final class InMemoryProductMetricsRepository implements ProductMetricsRepository
{
    /**
     * @var array<string, ProductMetrics>
     */
    private array $metrics = [];

    /**
     * @param array<string, int> $products the number of products of each currency
     */
    public function __construct(array $products = [])
    {
        foreach ($products as $currency => $number) {
            $this->add(new ProductMetrics(new CurrencyCode($currency), $number));
        }
    }

    public function add(ProductMetrics $metrics): void
    {
        $this->metrics[$metrics->currency->value] = $metrics;
    }

    public function ofCurrency(CurrencyCode $currency): ?ProductMetrics
    {
        return $this->metrics[$currency->value] ?? null;
    }

    public function search(Criteria $criteria): Collection
    {
        $matches = new InMemoryCollection($this->metrics)->matching($criteria);

        return new InMemoryCollection(array_values($matches->toArray()));
    }

    /**
     * The number of products of each currency, for the assertions of a test.
     *
     * @return array<string, int>
     */
    public function products(): array
    {
        return array_map(static fn (ProductMetrics $metrics): int => $metrics->products, $this->metrics);
    }
}
