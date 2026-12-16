<?php

namespace Admin\Tests\Product\Presentation\Services;

use Admin\Product\Presentation\Services\ProductLookup;
use App\Shared\Core\Domain\Error\InvalidIdentifier;
use App\Store\Product\Application\Product\Find\FindProduct;
use App\Store\Product\Application\Product\Find\FindProductHandler;
use App\Store\Product\Application\Product\Find\ProductFinder;
use App\Store\Product\Domain\Error\ProductNotFound;
use App\Store\Product\Domain\Model\ProductId;
use App\Tests\Store\Product\Domain\Model\ProductMother;
use App\Tests\Store\Product\Domain\Repository\InMemoryProductRepository;
use OpenSolid\Bus\Handler\HandlersLocator;
use OpenSolid\Bus\Middleware\HandlingMiddleware;
use OpenSolid\Bus\NativeMessageBus;
use OpenSolid\Core\Infrastructure\Bus\Query\NativeQueryBus;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class ProductLookupTest extends TestCase
{
    private InMemoryProductRepository $products;
    private ProductLookup $lookup;

    protected function setUp(): void
    {
        $this->products = new InMemoryProductRepository();
        $handler = new FindProductHandler(new ProductFinder($this->products));

        // The query bus of the application, with one handler in place of the handlers of the container.
        $this->lookup = new ProductLookup(new NativeQueryBus(new NativeMessageBus([
            new HandlingMiddleware(new HandlersLocator([FindProduct::class => [$handler]])),
        ])));
    }

    public function testFindsTheProductOfAnId(): void
    {
        $product = ProductMother::create();
        $this->products->add($product);

        self::assertSame($product, $this->lookup->find($product->id->value));
    }

    public function testAProductThatDoesNotExistIsNotFound(): void
    {
        $id = ProductId::generate();

        try {
            $this->lookup->find($id->value);
            self::fail('The lookup found a product that does not exist.');
        } catch (NotFoundHttpException $e) {
            self::assertEquals(ProductNotFound::withId($id), $e->getPrevious());
            self::assertSame(ProductNotFound::withId($id)->getMessage(), $e->getMessage());
        }
    }

    public function testAnIdThatIsNotValidIsNotFound(): void
    {
        try {
            $this->lookup->find('keyboard');
            self::fail('The lookup found a product for an id that is not valid.');
        } catch (NotFoundHttpException $e) {
            self::assertInstanceOf(InvalidIdentifier::class, $e->getPrevious());
            self::assertSame(InvalidIdentifier::notUuid('keyboard')->getMessage(), $e->getMessage());
        }
    }
}
