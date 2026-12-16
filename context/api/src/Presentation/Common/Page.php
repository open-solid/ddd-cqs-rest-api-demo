<?php

namespace Api\Presentation\Common;

use OpenSolid\Core\Domain\Repository\Paginator;
use OpenSolid\OpenApiBundle\Model\PaginatorInterface;

/**
 * One page of a collection, for the response of a #[GetCollection] endpoint. It gives the
 * paginator of a query to OpenApiBundle and converts each item to its response class.
 *
 * @template TItem of object
 * @template TResponse of object
 *
 * @implements PaginatorInterface<TResponse>
 * @implements \IteratorAggregate<array-key, TResponse>
 */
final readonly class Page implements \IteratorAggregate, PaginatorInterface
{
    /**
     * @param Paginator<TItem>           $paginator
     * @param \Closure(TItem): TResponse $mapper
     */
    public function __construct(
        private Paginator $paginator,
        private \Closure $mapper,
    ) {
    }

    /**
     * @return \Generator<int, TResponse>
     */
    public function getIterator(): \Generator
    {
        foreach ($this->paginator as $item) {
            yield ($this->mapper)($item);
        }
    }

    public function getTotalItems(): int
    {
        return $this->paginator->getTotalItems();
    }
}
