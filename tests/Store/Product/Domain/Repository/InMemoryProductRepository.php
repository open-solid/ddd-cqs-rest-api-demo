<?php

namespace App\Tests\Store\Product\Domain\Repository;

use App\Store\Product\Domain\Model\Product;
use App\Store\Product\Domain\Model\ProductId;
use App\Store\Product\Domain\Repository\ProductRepository;
use Doctrine\Common\Collections\Criteria;
use OpenSolid\Core\Domain\Repository\Collection;
use OpenSolid\Core\Domain\Repository\InMemoryCollection;

/**
 * Replaces the Doctrine repository in the unit tests.
 */
final class InMemoryProductRepository implements ProductRepository
{
    /**
     * @var array<string, Product>
     */
    private array $products = [];

    public function __construct(Product ...$products)
    {
        foreach ($products as $product) {
            $this->add($product);
        }
    }

    public function add(Product $product): void
    {
        $this->products[$product->id->value] = $product;
    }

    public function remove(Product $product): void
    {
        unset($this->products[$product->id->value]);
    }

    public function ofId(ProductId $id): ?Product
    {
        return $this->products[$id->value] ?? null;
    }

    public function search(Criteria $criteria): Collection
    {
        $matches = new InMemoryCollection($this->products)->matching($criteria);

        return new InMemoryCollection(array_values($matches->toArray()));
    }

    public function countByCurrency(): array
    {
        return array_count_values(array_map(
            static fn (Product $product): string => $product->price->currency->value,
            array_values($this->products),
        ));
    }
}
