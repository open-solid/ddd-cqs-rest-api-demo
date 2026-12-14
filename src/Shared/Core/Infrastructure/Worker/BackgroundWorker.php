<?php

namespace App\Shared\Core\Infrastructure\Worker;

use FrankenPHP\BackgroundWorker as WorkerHandle;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * The loop of a FrankenPHP background worker. The service has the name of the worker as its
 * tag index: #[AsTaggedItem('phemc')] for the worker with the name "phemc". The script
 * bin/worker.php runs it. See BackgroundWorkers.
 */
#[AutoconfigureTag]
interface BackgroundWorker
{
    public function run(WorkerHandle $handle): void;
}
