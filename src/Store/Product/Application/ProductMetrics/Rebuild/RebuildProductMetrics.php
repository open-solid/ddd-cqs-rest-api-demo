<?php

namespace App\Store\Product\Application\ProductMetrics\Rebuild;

use OpenSolid\Core\Application\Command\Message\Command;

/**
 * Counts the products again and replaces the product metrics with the result. Use it for the
 * products that are older than the projection, and after the loss of an event.
 *
 * @extends Command<void>
 */
final readonly class RebuildProductMetrics extends Command
{
}
