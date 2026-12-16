<?php

namespace App\Store\Product\Application\ProductMetrics\Decrease;

use App\Shared\Core\Domain\Model\CurrencyCode;
use OpenSolid\Core\Application\Command\Message\Command;

/**
 * Counts one product less in the metrics of a currency.
 *
 * @extends Command<void>
 */
final readonly class DecreaseProductMetrics extends Command
{
    public function __construct(
        public CurrencyCode $currency,
    ) {
    }
}
