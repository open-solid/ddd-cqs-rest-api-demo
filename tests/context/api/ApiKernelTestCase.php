<?php

namespace Api\Tests;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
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

    /**
     * Creates the tables of the entities in the test database, for a test that needs data.
     * DAMADoctrineTestBundle rolls the tables and the data back after each test.
     */
    protected static function createSchema(): EntityManagerInterface
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $em);
        new SchemaTool($em)->updateSchema($em->getMetadataFactory()->getAllMetadata());

        return $em;
    }

    /**
     * Sends a GET request that accepts JSON to the kernel.
     */
    protected static function getJson(string $uri): Response
    {
        $kernel = self::$kernel ?? self::bootKernel();

        return $kernel->handle(Request::create($uri, server: ['HTTP_ACCEPT' => 'application/json']));
    }
}
