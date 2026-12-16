<?php

namespace App\Store\Product\Application\ProductMetrics\Find;

use App\Store\Product\Domain\Model\ProductMetrics;
use App\Store\Product\Domain\Repository\ProductMetricsRepository;
use Doctrine\Common\Collections\Criteria;
use OpenSolid\Core\Application\Query\Handler\Attribute\AsQueryHandler;
use OpenSolid\Core\Domain\Repository\Collection;

#[AsQueryHandler]
final readonly class FindProductMetricsHandler
{
    public function __construct(
        private ProductMetricsRepository $metrics,
    ) {
    }

    /**
     * @return Collection<int, ProductMetrics>
     */
    public function __invoke(FindProductMetrics $query): Collection
    {
        return $this->metrics->search(
            Criteria::create()
                // A number can be zero or less for a short time, when the events of a product arrive out of order.
                ->where(Criteria::expr()->gt('products', 0))
                ->orderBy(['currency' => \SortDirection::Ascending]),
        );
    }
}
