<?php

namespace App\Store\Product\Application\Product\Search;

use App\Shared\Core\Domain\Model\CurrencyCode;
use App\Shared\Core\Domain\Model\Pagination;
use App\Shared\Core\Domain\Model\SearchTerm;
use OpenSolid\Core\Application\Query\Message\Query;
use OpenSolid\Core\Domain\Repository\Paginator;

/**
 * @extends Query<Paginator<ProductListItem>>
 */
final readonly class SearchProducts extends Query
{
    /**
     * @param SearchTerm|null   $search    a part of the product name, or null for all names
     * @param CurrencyCode|null $currency  the currency of the price, or null for all currencies
     * @param ProductSort       $sort      the value that gives the order of the products
     * @param \SortDirection    $direction the direction of the order
     */
    public function __construct(
        public Pagination $pagination = new Pagination(),
        public ?SearchTerm $search = null,
        public ?CurrencyCode $currency = null,
        public ProductSort $sort = ProductSort::Name,
        public \SortDirection $direction = \SortDirection::Ascending,
    ) {
    }
}
