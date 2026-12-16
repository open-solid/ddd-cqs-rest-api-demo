<?php

namespace App\Store\Product\Infrastructure\Projection;

use App\Shared\Core\Domain\Model\CurrencyCode;
use App\Store\Product\Application\ProductMetrics\Decrease\DecreaseProductMetrics;
use App\Store\Product\Application\ProductMetrics\Increase\IncreaseProductMetrics;
use App\Store\Product\Domain\Event\ProductCreated;
use App\Store\Product\Domain\Event\ProductDeleted;
use App\Store\Product\Domain\Event\ProductPriceChanged;
use OpenSolid\Core\Application\Command\Bus\CommandBus;
use OpenSolid\Core\Infrastructure\Bus\Event\Subscriber\Attribute\AsDomainEventSubscriber;

/**
 * Keeps the product metrics up to date with the events of the products.
 *
 * Each event gives all the values that its change needs, and each change adds or removes one
 * product. Thus the result is the same when the events arrive in another order. Each change is a
 * command, so it has its own transaction.
 */
#[AsDomainEventSubscriber]
final readonly class ProductMetricsProjector
{
    public function __construct(
        private CommandBus $commandBus,
    ) {
    }

    public function __invoke(ProductCreated|ProductPriceChanged|ProductDeleted $event): void
    {
        $currency = new CurrencyCode($event->currency);

        if ($event instanceof ProductCreated) {
            $this->commandBus->execute(new IncreaseProductMetrics($currency));

            return;
        }

        if ($event instanceof ProductDeleted) {
            $this->commandBus->execute(new DecreaseProductMetrics($currency));

            return;
        }

        $previousCurrency = new CurrencyCode($event->previousCurrency);

        // A new amount in the same currency changes no number.
        if (!$previousCurrency->equals($currency)) {
            $this->commandBus->execute(new DecreaseProductMetrics($previousCurrency));
            $this->commandBus->execute(new IncreaseProductMetrics($currency));
        }
    }
}
