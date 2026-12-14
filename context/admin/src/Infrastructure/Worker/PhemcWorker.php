<?php

namespace Admin\Infrastructure\Worker;

use App\Shared\Core\Infrastructure\Worker\WatchWorker;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Process\Process;

/**
 * Compiles the .phem files of the admin context to var/phem, and compiles them again when you
 * save them.
 */
#[AsTaggedItem('phemc')]
final class PhemcWorker extends WatchWorker
{
    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
        #[Autowire('%kernel.context_dir%/src')]
        private readonly string $sourceDir,
    ) {
    }

    protected function start(): Process
    {
        $process = new Process([$this->binary(), 'watch', $this->sourceDir], $this->projectDir, timeout: null);
        $process->start();

        return $process;
    }

    /**
     * The path of the native phemc binary. The worker runs the binary itself, not the
     * vendor/bin/phemc script: the script starts the binary as a child process, and a stop of
     * the script does not stop that child.
     */
    private function binary(): string
    {
        $pattern = $this->projectDir.'/vendor/phem/phem/bin/phemc-*';

        if ([] === (glob($pattern) ?: [])) {
            // The script downloads the binary of the installed Phem version on its first run.
            new Process(['php', 'vendor/bin/phemc', '--version'], $this->projectDir, timeout: 120)->mustRun();
        }

        return glob($pattern)[0] ?? throw new \LogicException(sprintf('No phemc binary matches "%s".', $pattern));
    }
}
