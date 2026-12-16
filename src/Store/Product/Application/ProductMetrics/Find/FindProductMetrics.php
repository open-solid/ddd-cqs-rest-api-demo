<?php

namespace App\Store\Product\Application\ProductMetrics\Find;

use App\Store\Product\Domain\Model\ProductMetrics;
use OpenSolid\Core\Application\Query\Message\Query;
use OpenSolid\Core\Domain\Repository\Collection;

/**
 * Gives the metrics of each currency that has products, in the order of the currency codes.
 *
 * @extends Query<Collection<int, ProductMetrics>>
 */
final readonly class FindProductMetrics extends Query
{
}
