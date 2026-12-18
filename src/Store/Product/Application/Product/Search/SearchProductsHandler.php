<?php

namespace App\Store\Product\Application\Product\Search;

use App\Store\Product\Domain\Repository\ProductRepository;
use Doctrine\Common\Collections\Criteria;
use OpenSolid\Core\Application\Query\Handler\Attribute\AsQueryHandler;
use OpenSolid\Core\Domain\Repository\Paginator;
use OpenSolid\Core\Domain\Repository\SelectablePaginator;

#[AsQueryHandler]
final readonly class SearchProductsHandler
{
    public function __construct(
        private ProductRepository $products,
    ) {
    }

    /**
     * @return Paginator<ProductListItem>
     */
    public function __invoke(SearchProducts $query): Paginator
    {
        // The name and the id give the order of two products with the same value.
        $criteria = Criteria::create()->orderBy([$query->sort->field() => $query->direction] + [
            'name' => \SortDirection::Ascending,
            'id' => \SortDirection::Ascending,
        ]);

        if (null !== $query->search) {
            $criteria->andWhere(Criteria::expr()->contains('name', $query->search->value));
        }

        if (null !== $query->currency) {
            $criteria->andWhere(Criteria::expr()->in('price.currency', [$query->currency]));
        }

        return new SelectablePaginator(
            $this->products->search($criteria),
            $query->pagination->page,
            $query->pagination->size,
            ProductListItem::from(...),
        );
    }
}
