<?php

namespace Api\Tests\Presentation\OpenApi;

use Api\Tests\ApiKernelTestCase;
use Symfony\Component\HttpFoundation\Request;

final class OpenApiDocumentTest extends ApiKernelTestCase
{
    public function testTheRootPathShowsTheDocumentWithNoValidationError(): void
    {
        $response = self::bootKernel()->handle(Request::create('/'));

        self::assertSame(200, $response->getStatusCode());

        $content = (string) $response->getContent();

        self::assertStringContainsString('swagger-ui', $content);
        self::assertStringContainsString('openapi.json', $content);
        self::assertStringNotContainsString('Validation error', $content);
    }

    public function testTheSwaggerUiAsksForJson(): void
    {
        $response = self::bootKernel()->handle(Request::create('/'));

        self::assertSame(200, $response->getStatusCode());

        $content = (string) $response->getContent();

        self::assertStringContainsString('requestInterceptor', $content);
        self::assertStringContainsString('request.headers.accept = "application\\/json"', $content);
    }

    public function testTheDocumentHasTheVersionAndTheInfoOfTheApi(): void
    {
        $response = self::bootKernel()->handle(Request::create('/openapi.json'));

        self::assertSame(200, $response->getStatusCode());

        $document = json_decode((string) $response->getContent(), true, flags: \JSON_THROW_ON_ERROR);

        self::assertIsArray($document);
        self::assertSame('3.1.0', $document['openapi'] ?? null);
        self::assertIsArray($document['info'] ?? null);
        self::assertSame('Store API', $document['info']['title'] ?? null);
        self::assertSame('1.0.0', $document['info']['version'] ?? null);
    }
}
