<?php

namespace App\Shared\Core\Domain\Model;

use App\Shared\Core\Domain\Error\InvalidPagination;

/**
 * The page of a list that a query returns.
 */
final readonly class Pagination
{
    public const int DEFAULT_SIZE = 10;
    public const int MAX_SIZE = 100;

    /**
     * @param int $page the page number, from 1
     * @param int $size the number of items on a page
     */
    public function __construct(
        public int $page = 1,
        public int $size = self::DEFAULT_SIZE,
    ) {
        if ($page < 1) {
            throw InvalidPagination::pageTooLow();
        }

        if ($size < 1 || $size > self::MAX_SIZE) {
            throw InvalidPagination::sizeOutOfRange(self::MAX_SIZE);
        }
    }

    public function equals(self $other): bool
    {
        return $this->page === $other->page && $this->size === $other->size;
    }
}
