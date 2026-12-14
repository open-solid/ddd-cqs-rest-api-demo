<?php

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

// APP_CONTEXT selects the kernel context of this entry point, such as "admin" or "api".
return static function (array $context): Kernel {
    $environment = $context['APP_ENV'] ?? null;
    $kernelContext = $context['APP_CONTEXT'] ?? null;

    if (!is_string($environment) || !is_string($kernelContext)) {
        throw new LogicException('The "APP_ENV" and "APP_CONTEXT" values of the runtime context must be strings.');
    }

    return new Kernel($environment, (bool) ($context['APP_DEBUG'] ?? false), $kernelContext);
};
