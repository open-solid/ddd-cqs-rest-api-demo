<?php

namespace App\Store\Product\Application\ProductMetrics\Increase;

use App\Store\Product\Domain\Model\ProductMetrics;
use App\Store\Product\Domain\Repository\ProductMetricsRepository;
use OpenSolid\Core\Application\Command\Handler\Attribute\AsCommandHandler;

#[AsCommandHandler]
final readonly class IncreaseProductMetricsHandler
{
    public function __construct(
        private ProductMetricsRepository $metrics,
    ) {
    }

    public function __invoke(IncreaseProductMetrics $command): void
    {
        $metrics = $this->metrics->ofCurrency($command->currency);

        if (null === $metrics) {
            $metrics = new ProductMetrics($command->currency);
            $this->metrics->add($metrics);
        }

        $metrics->increase();
    }
}
