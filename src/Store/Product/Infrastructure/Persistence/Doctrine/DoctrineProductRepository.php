<?php

namespace App\Store\Product\Infrastructure\Persistence\Doctrine;

use App\Store\Product\Domain\Model\Product;
use App\Store\Product\Domain\Model\ProductId;
use App\Store\Product\Domain\Repository\ProductRepository;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\EntityManagerInterface;
use OpenSolid\Core\Domain\Repository\Collection;
use OpenSolid\Core\Infrastructure\Persistence\Doctrine\ORM\LazyCriteriaCollection;

/**
 * The repository does not flush. The command bus of OpenSolid runs each
 * command handler in a Doctrine transaction, and that transaction flushes.
 */
final readonly class DoctrineProductRepository implements ProductRepository
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    public function add(Product $product): void
    {
        $this->em->persist($product);
    }

    public function remove(Product $product): void
    {
        $this->em->remove($product);
    }

    public function ofId(ProductId $id): ?Product
    {
        return $this->em->find(Product::class, $id);
    }

    public function search(Criteria $criteria): Collection
    {
        return LazyCriteriaCollection::for($this->em, Product::class, $criteria);
    }

    public function countByCurrency(): array
    {
        $rows = $this->em
            ->createQuery(sprintf('SELECT p.price.currency AS currency, COUNT(p.id) AS products FROM %s p GROUP BY p.price.currency', Product::class))
            ->getScalarResult();
        $counts = [];

        foreach ($rows as $row) {
            if (\is_array($row) && \is_string($row['currency'] ?? null) && is_numeric($row['products'] ?? null)) {
                $counts[$row['currency']] = (int) $row['products'];
            }
        }

        return $counts;
    }
}
