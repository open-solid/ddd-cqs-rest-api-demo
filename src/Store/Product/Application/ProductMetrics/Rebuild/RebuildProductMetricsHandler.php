<?php

namespace App\Store\Product\Application\ProductMetrics\Rebuild;

use App\Shared\Core\Domain\Model\CurrencyCode;
use App\Store\Product\Domain\Model\ProductMetrics;
use App\Store\Product\Domain\Repository\ProductMetricsRepository;
use App\Store\Product\Domain\Repository\ProductRepository;
use Doctrine\Common\Collections\Criteria;
use OpenSolid\Core\Application\Command\Handler\Attribute\AsCommandHandler;

#[AsCommandHandler]
final readonly class RebuildProductMetricsHandler
{
    public function __construct(
        private ProductRepository $products,
        private ProductMetricsRepository $metrics,
    ) {
    }

    public function __invoke(RebuildProductMetrics $command): void
    {
        $counts = $this->products->countByCurrency();

        foreach ($this->metrics->search(Criteria::create()) as $metrics) {
            // A currency that has no products now keeps its metrics, with zero products.
            $metrics->recount($counts[$metrics->currency->value] ?? 0);
            unset($counts[$metrics->currency->value]);
        }

        foreach ($counts as $currency => $products) {
            $this->metrics->add(new ProductMetrics(new CurrencyCode($currency), $products));
        }
    }
}
