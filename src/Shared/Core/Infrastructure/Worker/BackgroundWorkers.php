<?php

namespace App\Shared\Core\Infrastructure\Worker;

use FrankenPHP\BackgroundWorker as WorkerHandle;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;

/**
 * Runs the background worker that a script started, by its name.
 */
#[Autoconfigure(public: true)]
final readonly class BackgroundWorkers
{
    public function __construct(
        #[AutowireLocator(BackgroundWorker::class)]
        private ContainerInterface $workers,
    ) {
    }

    public function run(string $name, WorkerHandle $handle): void
    {
        if (!$this->workers->has($name)) {
            throw new \LogicException(sprintf('No service runs the background worker "%s": add #[AsTaggedItem(\'%1$s\')] to a %s.', $name, BackgroundWorker::class));
        }

        $worker = $this->workers->get($name);

        if (!$worker instanceof BackgroundWorker) {
            throw new \LogicException(sprintf('The service of the background worker "%s" must implement %s.', $name, BackgroundWorker::class));
        }

        $worker->run($handle);
    }
}
