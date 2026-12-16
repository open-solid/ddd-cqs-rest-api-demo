<?php

namespace Api\Tests\Presentation\Product;

use Api\Tests\ApiKernelTestCase;
use App\Store\Product\Domain\Model\Product;
use App\Store\Product\Domain\Model\ProductId;
use App\Tests\Store\Product\Domain\Model\ProductMother;
use Symfony\Component\HttpFoundation\Request;

/**
 * Sends the requests to the kernel, with the product of the test database.
 */
final class GetProductEndpointTest extends ApiKernelTestCase
{
    private Product $mouse;

    protected function setUp(): void
    {
        $em = self::createSchema();

        $em->persist($this->mouse = ProductMother::create(name: 'Mouse', amount: 1950, currency: 'EUR'));
        $em->flush();
        $em->clear();
    }

    public function testReturnsTheProduct(): void
    {
        $response = self::getJson('/products/'.$this->mouse->id->value);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('application/json', $response->headers->get('Content-Type'));
        self::assertJsonStringEqualsJsonString(
            json_encode([
                'id' => $this->mouse->id->value,
                'name' => 'Mouse',
                'amount' => 1950,
                'currency' => 'EUR',
                'createdAt' => $this->mouse->createdAt->format(\DATE_RFC3339),
            ], \JSON_THROW_ON_ERROR),
            (string) $response->getContent(),
        );
    }

    public function testReturnsNotFoundForAProductThatDoesNotExist(): void
    {
        $response = self::getJson('/products/'.ProductId::generate()->value);

        self::assertSame(404, $response->getStatusCode());
        self::assertSame('application/problem+json', $response->headers->get('Content-Type'));
        self::assertStringContainsString('"status":404', (string) $response->getContent());
    }

    public function testRejectsAnIdThatIsNotAUuid(): void
    {
        $response = self::getJson('/products/not-a-uuid');

        self::assertSame(422, $response->getStatusCode());
        self::assertSame('application/problem+json', $response->headers->get('Content-Type'));
        self::assertStringContainsString('This is not a valid UUID.', (string) $response->getContent());
    }

    public function testRejectsAMethodThatIsNotGet(): void
    {
        $response = self::bootKernel()->handle(Request::create('/products/'.$this->mouse->id->value, 'DELETE'));

        self::assertSame(405, $response->getStatusCode());
    }

    public function testTheOpenApiDocumentDescribesTheEndpoint(): void
    {
        $document = json_decode((string) self::getJson('/openapi.json')->getContent(), true, flags: \JSON_THROW_ON_ERROR);

        self::assertIsArray($document);
        self::assertIsArray($document['paths'] ?? null);
        self::assertIsArray($document['paths']['/products/{id}'] ?? null);
        self::assertIsArray($operation = $document['paths']['/products/{id}']['get'] ?? null);
        self::assertIsArray($operation['responses'] ?? null);
        self::assertSame([200, 404, 422], array_keys($operation['responses']));
    }
}
