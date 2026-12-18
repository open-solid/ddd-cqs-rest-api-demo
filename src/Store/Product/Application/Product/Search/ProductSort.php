<?php

namespace App\Store\Product\Application\Product\Search;

/**
 * The value that gives the order of the products of a search.
 */
enum ProductSort: string
{
    case Name = 'name';
    case Price = 'price';
    case Currency = 'currency';
    case Created = 'created';

    /**
     * The field of the product that holds the value.
     */
    public function field(): string
    {
        return match ($this) {
            self::Name => 'name',
            self::Price => 'price.amount',
            self::Currency => 'price.currency',
            self::Created => 'createdAt',
        };
    }
}
