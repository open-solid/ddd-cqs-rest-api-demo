<?php

// The FrankenPHP API that the code uses. PHPStan runs with the PHP CLI, which does not have it.
// The source is frankenphp.stub.php of the FrankenPHP build in etc/docker/compose.yaml.

namespace {
    const FRANKENPHP_LOG_LEVEL_DEBUG = -4;
    const FRANKENPHP_LOG_LEVEL_INFO = 0;
    const FRANKENPHP_LOG_LEVEL_WARN = 4;
    const FRANKENPHP_LOG_LEVEL_ERROR = 8;

    /**
     * @param array<string, mixed> $context
     */
    function frankenphp_log(string $message, int $level = 0, array $context = []): void
    {
    }
}

namespace FrankenPHP {
    final class BackgroundWorker
    {
        private function __construct()
        {
        }

        public static function current(): self
        {
        }

        public function getName(): string
        {
        }

        public function ready(): void
        {
        }

        public function isRunning(): bool
        {
        }

        public function wait(?float $timeout = null): bool
        {
        }
    }
}
