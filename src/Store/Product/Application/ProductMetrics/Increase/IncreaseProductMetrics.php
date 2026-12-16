<?php

namespace App\Store\Product\Application\ProductMetrics\Increase;

use App\Shared\Core\Domain\Model\CurrencyCode;
use OpenSolid\Core\Application\Command\Message\Command;

/**
 * Counts one product more in the metrics of a currency.
 *
 * @extends Command<void>
 */
final readonly class IncreaseProductMetrics extends Command
{
    public function __construct(
        public CurrencyCode $currency,
    ) {
    }
}
