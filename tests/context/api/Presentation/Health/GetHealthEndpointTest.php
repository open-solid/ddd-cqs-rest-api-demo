<?php

namespace Api\Tests\Presentation\Health;

use Api\Tests\ApiKernelTestCase;
use Symfony\Component\HttpFoundation\Request;

final class GetHealthEndpointTest extends ApiKernelTestCase
{
    public function testReturnsTheOkStatus(): void
    {
        $response = self::bootKernel()->handle(Request::create('/health', server: ['HTTP_ACCEPT' => 'application/json']));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('application/json', $response->headers->get('Content-Type'));
        self::assertJsonStringEqualsJsonString('{"status": "ok"}', (string) $response->getContent());
    }

    public function testRejectsAMethodThatIsNotGet(): void
    {
        $response = self::bootKernel()->handle(Request::create('/health', 'POST'));

        self::assertSame(405, $response->getStatusCode());
    }

    public function testTheOpenApiDocumentDescribesTheEndpoint(): void
    {
        $response = self::bootKernel()->handle(Request::create('/openapi.json'));

        self::assertSame(200, $response->getStatusCode());

        $document = json_decode((string) $response->getContent(), true, flags: \JSON_THROW_ON_ERROR);

        self::assertIsArray($document);
        self::assertIsArray($document['paths'] ?? null);
        self::assertArrayHasKey('/health', $document['paths']);
        self::assertIsArray($document['components'] ?? null);
        self::assertIsArray($document['components']['schemas'] ?? null);
        self::assertArrayHasKey('HealthResponse', $document['components']['schemas']);
    }
}
