<?php

namespace App\Store\Product\Infrastructure\Persistence\Doctrine;

use App\Shared\Core\Domain\Model\CurrencyCode;
use App\Store\Product\Domain\Model\ProductMetrics;
use App\Store\Product\Domain\Repository\ProductMetricsRepository;
use Doctrine\Common\Collections\Criteria;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use OpenSolid\Core\Domain\Repository\Collection;
use OpenSolid\Core\Infrastructure\Persistence\Doctrine\ORM\LazyCriteriaCollection;

/**
 * The repository does not flush. The command bus of OpenSolid runs each
 * command handler in a Doctrine transaction, and that transaction flushes.
 */
final readonly class DoctrineProductMetricsRepository implements ProductMetricsRepository
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    public function add(ProductMetrics $metrics): void
    {
        $this->em->persist($metrics);
    }

    public function ofCurrency(CurrencyCode $currency): ?ProductMetrics
    {
        // The lock reads the row again and keeps it until the commit. Another worker that wants
        // the same row waits, so it adds to the new number and no change is lost. The lock needs
        // the transaction of a command. SQLite has no row lock: it lets one transaction write.
        return $this->em->find(ProductMetrics::class, $currency, LockMode::PESSIMISTIC_WRITE);
    }

    public function search(Criteria $criteria): Collection
    {
        return LazyCriteriaCollection::for($this->em, ProductMetrics::class, $criteria);
    }
}
