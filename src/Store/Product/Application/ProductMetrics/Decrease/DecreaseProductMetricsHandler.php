<?php

namespace App\Store\Product\Application\ProductMetrics\Decrease;

use App\Store\Product\Domain\Model\ProductMetrics;
use App\Store\Product\Domain\Repository\ProductMetricsRepository;
use OpenSolid\Core\Application\Command\Handler\Attribute\AsCommandHandler;

#[AsCommandHandler]
final readonly class DecreaseProductMetricsHandler
{
    public function __construct(
        private ProductMetricsRepository $metrics,
    ) {
    }

    public function __invoke(DecreaseProductMetrics $command): void
    {
        $metrics = $this->metrics->ofCurrency($command->currency);

        // The event of a deletion can arrive before the event of the creation: the number is then
        // less than zero until the late event arrives.
        if (null === $metrics) {
            $metrics = new ProductMetrics($command->currency);
            $this->metrics->add($metrics);
        }

        $metrics->decrease();
    }
}
