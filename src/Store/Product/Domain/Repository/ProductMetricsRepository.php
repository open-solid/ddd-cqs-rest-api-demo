<?php

namespace App\Store\Product\Domain\Repository;

use App\Shared\Core\Domain\Model\CurrencyCode;
use App\Store\Product\Domain\Model\ProductMetrics;
use Doctrine\Common\Collections\Criteria;
use OpenSolid\Core\Domain\Repository\Collection;

interface ProductMetricsRepository
{
    public function add(ProductMetrics $metrics): void;

    /**
     * Gives the metrics of a currency to a command that changes them. The metrics stay locked
     * until the transaction of the command ends, because many workers can change the metrics of
     * one currency at the same time.
     */
    public function ofCurrency(CurrencyCode $currency): ?ProductMetrics;

    /**
     * @return Collection<int, ProductMetrics>
     */
    public function search(Criteria $criteria): Collection;
}
