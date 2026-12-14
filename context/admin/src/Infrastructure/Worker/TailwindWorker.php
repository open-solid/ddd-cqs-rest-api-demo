<?php

namespace Admin\Infrastructure\Worker;

use App\Shared\Core\Infrastructure\Worker\WatchWorker;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Process\Process;
use Symfonycasts\TailwindBundle\TailwindBuilder;

/**
 * Builds the CSS of the admin context with Tailwind, and builds it again when a source changes.
 */
#[AsTaggedItem('tailwind')]
final class TailwindWorker extends WatchWorker
{
    public function __construct(
        #[Autowire(service: '.tailwind.builder')]
        private readonly TailwindBuilder $builder,
    ) {
    }

    protected function start(): Process
    {
        return $this->builder->runBuild(watch: true, poll: false, minify: false);
    }
}
