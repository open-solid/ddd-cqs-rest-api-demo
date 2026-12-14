<?php

use App\Kernel;

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

return static function (array $context): Kernel {
    $environment = $context['APP_ENV'] ?? null;

    if (!is_string($environment)) {
        throw new LogicException('The "APP_ENV" value of the runtime context is not a string.');
    }

    return new Kernel($environment, (bool) ($context['APP_DEBUG'] ?? false));
};
