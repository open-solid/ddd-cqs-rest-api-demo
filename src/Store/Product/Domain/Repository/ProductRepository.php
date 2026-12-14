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
}
