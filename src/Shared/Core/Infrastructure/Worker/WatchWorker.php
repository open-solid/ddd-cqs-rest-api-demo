<?php

namespace App\Shared\Core\Infrastructure\Worker;

use FrankenPHP\BackgroundWorker as WorkerHandle;
use Symfony\Component\Process\Process;

/**
 * A background worker that keeps one watch process alive, such as a compiler that builds the
 * files again on each change. It writes the output of the process to the server log, starts the
 * process again when it stops, and stops it when FrankenPHP drains the worker.
 */
abstract class WatchWorker implements BackgroundWorker
{
    /** The time between two checks of the process, in seconds. */
    private const float CHECK_INTERVAL = 0.25;

    /** The time before a new start of a process that stopped, in seconds. */
    private const float RESTART_DELAY = 2.0;

    /** The time that the process has to stop before a kill signal, in seconds. */
    private const float STOP_TIMEOUT = 3.0;

    /**
     * Starts the watch process and returns it.
     */
    abstract protected function start(): Process;

    final public function run(WorkerHandle $handle): void
    {
        $name = $handle->getName();
        $process = $this->start();
        $handle->ready();

        // wait() returns false when FrankenPHP drains the worker: a restart or the shutdown.
        while ($handle->wait(self::CHECK_INTERVAL)) {
            self::log($name, $process);

            if ($process->isRunning()) {
                continue;
            }

            frankenphp_log(sprintf('[%s] The process stopped with the exit code %d. A new one starts.', $name, $process->getExitCode() ?? -1), \FRANKENPHP_LOG_LEVEL_WARN);

            if (!$handle->wait(self::RESTART_DELAY)) {
                return;
            }

            $process = $this->start();
        }

        $process->stop(self::STOP_TIMEOUT);
        self::log($name, $process);
    }

    private static function log(string $name, Process $process): void
    {
        $output = $process->getIncrementalOutput().$process->getIncrementalErrorOutput();

        foreach (preg_split('/\R/', $output, flags: \PREG_SPLIT_NO_EMPTY) ?: [] as $line) {
            frankenphp_log(sprintf('[%s] %s', $name, $line));
        }
    }
}
