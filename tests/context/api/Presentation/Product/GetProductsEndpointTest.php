<?php

namespace Api\Tests\Presentation\Product;

use Api\Tests\ApiKernelTestCase;
use App\Store\Product\Domain\Model\Product;
use App\Tests\Store\Product\Domain\Model\ProductMother;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends the requests to the kernel, with the products of the test database.
 */
final class GetProductsEndpointTest extends ApiKernelTestCase
{
    private Product $keyboard;
    private Product $monitor;
    private Product $mouse;

    protected function setUp(): void
    {
        $em = self::createSchema();

        // not in the order of the names
        $em->persist($this->mouse = ProductMother::create(name: 'Mouse', amount: 1950, currency: 'EUR'));
        $em->persist($this->keyboard = ProductMother::create(name: 'Keyboard', amount: 4999, currency: 'USD'));
        $em->persist($this->monitor = ProductMother::create(name: 'Monitor', amount: 25000, currency: 'USD'));
        $em->flush();
        $em->clear();
    }

    public function testReturnsTheProductsInTheOrderOfTheNames(): void
    {
        $response = self::getJson('/products');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('application/json', $response->headers->get('Content-Type'));
        self::assertPage([$this->keyboard, $this->monitor, $this->mouse], 3, $response);
    }

    public function testReturnsOnePage(): void
    {
        self::assertPage([$this->keyboard, $this->monitor], 3, self::getJson('/products?itemsPerPage=2'));
        self::assertPage([$this->mouse], 3, self::getJson('/products?itemsPerPage=2&page=2'));
    }

    public function testAPageAfterTheLastPageHasNoItem(): void
    {
        self::assertPage([], 3, self::getJson('/products?page=2'));
    }

    public function testSearchesByAPartOfTheName(): void
    {
        self::assertPage([$this->monitor, $this->mouse], 2, self::getJson('/products?search=mo'));
        self::assertPage([], 0, self::getJson('/products?search=camera'));
    }

    public function testFiltersByTheCurrency(): void
    {
        self::assertPage([$this->mouse], 1, self::getJson('/products?currency=EUR'));
        self::assertPage([], 0, self::getJson('/products?currency=JPY'));
    }

    public function testUsesTheSearchAndTheCurrencyTogether(): void
    {
        self::assertPage([$this->monitor], 1, self::getJson('/products?search=mo&currency=USD'));
    }

    public function testAnEmptyValueIsNoFilter(): void
    {
        self::assertPage([$this->keyboard, $this->monitor, $this->mouse], 3, self::getJson('/products?search=&currency='));
    }

    #[TestWith(['page=0', 'page'])]
    #[TestWith(['page=abc', 'page'])]
    #[TestWith(['itemsPerPage=0', 'itemsPerPage'])]
    #[TestWith(['itemsPerPage=101', 'itemsPerPage'])]
    #[TestWith(['currency=usd', 'currency'])]
    #[TestWith(['currency=EURO', 'currency'])]
    #[TestWith(['currency=USD%0A', 'currency'])]
    #[TestWith(['search=aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa', 'search'])]
    public function testRejectsAQueryParameterThatIsNotValid(string $queryString, string $parameter): void
    {
        $response = self::getJson('/products?'.$queryString);

        self::assertSame(422, $response->getStatusCode());
        self::assertSame('application/problem+json', $response->headers->get('Content-Type'));
        self::assertStringContainsString(sprintf('"propertyPath":"%s"', $parameter), (string) $response->getContent());
    }

    public function testTheOpenApiDocumentDescribesTheEndpoint(): void
    {
        $document = json_decode((string) self::getJson('/openapi.json')->getContent(), true, flags: \JSON_THROW_ON_ERROR);

        self::assertIsArray($document);
        self::assertIsArray($document['paths'] ?? null);
        self::assertIsArray($document['paths']['/products'] ?? null);
        self::assertIsArray($operation = $document['paths']['/products']['get'] ?? null);
        self::assertIsArray($operation['parameters'] ?? null);
        self::assertSame(['search', 'currency', 'page', 'itemsPerPage'], array_column($operation['parameters'], 'name'));
        self::assertIsArray($operation['responses'] ?? null);
        self::assertSame([200, 422], array_keys($operation['responses']));
        self::assertIsArray($document['components'] ?? null);
        self::assertIsArray($document['components']['schemas'] ?? null);
        self::assertArrayHasKey('ProductResponse', $document['components']['schemas']);
    }

    /**
     * @param list<Product> $products
     */
    private static function assertPage(array $products, int $totalItems, Response $response): void
    {
        $items = array_map(static fn (Product $product): array => [
            'id' => $product->id->value,
            'name' => $product->name->value,
            'amount' => $product->price->amount,
            'currency' => $product->price->currency->value,
            'createdAt' => $product->createdAt->format(\DATE_RFC3339),
        ], $products);

        self::assertSame(200, $response->getStatusCode());
        self::assertJsonStringEqualsJsonString(
            json_encode(['items' => $items, 'totalItems' => $totalItems], \JSON_THROW_ON_ERROR),
            (string) $response->getContent(),
        );
    }
}
