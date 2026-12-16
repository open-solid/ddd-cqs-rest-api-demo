<?php

namespace Admin\Product\Presentation\Console;

use App\Store\Product\Application\ProductMetrics\Find\FindProductMetrics;
use App\Store\Product\Application\ProductMetrics\Rebuild\RebuildProductMetrics;
use OpenSolid\Core\Application\Command\Bus\CommandBus;
use OpenSolid\Core\Application\Query\Bus\QueryBus;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Counts the products again for the numbers of the dashboard: make console c="app:product-metrics:rebuild".
 */
#[AsCommand('app:product-metrics:rebuild', 'Count the products again and replace the product metrics of the dashboard')]
final readonly class RebuildProductMetricsCommand
{
    public function __construct(
        private CommandBus $commandBus,
        private QueryBus $queryBus,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $this->commandBus->execute(new RebuildProductMetrics());
        $currencies = 0;
        $products = 0;

        foreach ($this->queryBus->ask(new FindProductMetrics()) as $metrics) {
            ++$currencies;
            $products += $metrics->products;
        }

        $io->success(sprintf('The product metrics now count %d products in %d currencies.', $products, $currencies));

        return Command::SUCCESS;
    }
}
