<?php

namespace Api\Tests;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * The base class of the tests that need the kernel of the api context.
 */
abstract class ApiKernelTestCase extends KernelTestCase
{
    /**
     * @param array<string, mixed> $options
     */
    protected static function createKernel(array $options = []): KernelInterface
    {
        $environment = $options['environment'] ?? 'test';
        $context = $options['context'] ?? 'api';

        if (!\is_string($environment) || !\is_string($context)) {
            throw new \LogicException('The "environment" and "context" options must be strings.');
        }

        return new \Kernel($environment, (bool) ($options['debug'] ?? true), $context);
    }
}
