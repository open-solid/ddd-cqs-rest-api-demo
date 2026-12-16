<?php

namespace App\Store\Product\Domain\Repository;

use App\Store\Product\Domain\Model\Product;
use App\Store\Product\Domain\Model\ProductId;
use Doctrine\Common\Collections\Criteria;
use OpenSolid\Core\Domain\Repository\Collection;

interface ProductRepository
{
    public function add(Product $product): void;

    public function remove(Product $product): void;

    public function ofId(ProductId $id): ?Product;

    /**
     * @return Collection<int, Product>
     */
    public function search(Criteria $criteria): Collection;

    /**
     * The number of products of each currency that has products.
     *
     * @return array<string, int> the keys are ISO 4217 codes
     */
    public function countByCurrency(): array;
}
