<?php

namespace App\Store\Product\Application\Product\Search;

use App\Store\Product\Domain\Model\Product;
use OpenSolid\Core\Application\Query\Message\Query;
use OpenSolid\Core\Domain\Repository\Collection;

/**
 * @extends Query<Collection<int, Product>>
 */
final readonly class SearchProducts extends Query
{
}
