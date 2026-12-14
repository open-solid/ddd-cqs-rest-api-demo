<?php

// The entry point of the FrankenPHP background workers. It starts the kernel of the context and
// runs the service that has the name of the worker. See App\Shared\Core\Infrastructure\Worker\BackgroundWorkers.

use App\Shared\Core\Infrastructure\Worker\BackgroundWorkers;
use FrankenPHP\BackgroundWorker as WorkerHandle;

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

return static function (array $context): Closure {
    $environment = $context['APP_ENV'] ?? null;
    $kernelContext = $context['APP_CONTEXT'] ?? null;

    if (!is_string($environment) || !is_string($kernelContext)) {
        throw new LogicException('The "APP_ENV" and "APP_CONTEXT" values of the runtime context must be strings.');
    }

    $kernel = new Kernel($environment, (bool) ($context['APP_DEBUG'] ?? false), $kernelContext);
    $kernel->boot();
    $workers = $kernel->getContainer()->get(BackgroundWorkers::class);

    if (!$workers instanceof BackgroundWorkers) {
        throw new LogicException(sprintf('The "%s" service is not available in the "%s" context.', BackgroundWorkers::class, $kernelContext));
    }

    return static function () use ($workers): void {
        $handle = WorkerHandle::current();
        $workers->run($handle->getName(), $handle);
    };
};
