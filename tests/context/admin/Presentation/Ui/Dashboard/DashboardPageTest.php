<?php

namespace Admin\Tests\Presentation\Ui\Dashboard;

use Admin\Tests\AdminKernelTestCase;
use App\Shared\Core\Domain\Model\CurrencyCode;
use App\Store\Product\Application\Product\Create\CreateProduct;
use App\Store\Product\Application\Product\Delete\DeleteProduct;
use App\Store\Product\Application\Product\Update\UpdateProduct;
use App\Store\Product\Application\ProductMetrics\Rebuild\RebuildProductMetrics;
use App\Store\Product\Domain\Model\Product;
use App\Store\Product\Domain\Model\ProductName;
use App\Store\Product\Domain\Model\ProductPrice;
use App\Tests\Store\Product\Domain\Model\ProductMother;
use Doctrine\ORM\EntityManagerInterface;
use OpenSolid\Core\Application\Command\Bus\CommandBus;
use Phem\Test\InteractsWithPhem;

/**
 * Run "make phem" first: the test uses the compiled .phem files.
 *
 * The dashboard reads the product metrics, so the tests change the products with commands. The
 * tests run without the Messenger worker: the projector of the metrics runs before the command
 * returns.
 */
final class DashboardPageTest extends AdminKernelTestCase
{
    use InteractsWithPhem;

    private EntityManagerInterface $em;
    private CommandBus $commandBus;

    protected function setUp(): void
    {
        $this->em = self::createSchema();
        $commandBus = self::getContainer()->get(CommandBus::class);
        self::assertInstanceOf(CommandBus::class, $commandBus);
        $this->commandBus = $commandBus;
    }

    public function testShowsTheDashboardWithTheMenu(): void
    {
        $this->visit('/')
            ->assertSelectorTextContains('h1', 'Dashboard')
            ->assertSelectorExists('nav a[aria-current="page"][href="/"]')
            ->assertSelectorExists('nav a[href="/products"]:not([aria-current])');
    }

    public function testShowsTheNumbersOfTheCatalogWithTheLargestCurrencyFirst(): void
    {
        $this->addProducts(['EUR' => 1, 'GBP' => 3, 'JPY' => 1]);

        $this->visit('/')
            ->assertSelectorTextContains('main [data-total]', '5')
            ->assertSee('3 currencies')
            ->assertSee('Products in the catalog')
            ->assertSelectorTextContains('main dl div:nth-of-type(1) dd', 'GBP')
            ->assertSelectorTextContains('main dl div:nth-of-type(2) dd', '60%')
            ->assertSelectorCount(4, 'main ul li')
            // The largest share is first. The other currencies of the list keep their order.
            ->assertSelectorTextContains('main ul li:nth-of-type(1)', 'GBP')
            ->assertSelectorExists('main ul li:nth-of-type(1) [style="width: 60%"]')
            ->assertSelectorTextContains('main ul li:nth-of-type(2)', 'EUR')
            ->assertSelectorExists('main ul li:nth-of-type(2) [style="width: 20%"]')
            ->assertSelectorTextContains('main ul li:nth-of-type(3)', 'Other')
            ->assertSelectorTextContains('main ul li:nth-of-type(4)', 'USD')
            ->assertSelectorExists('main ul li:nth-of-type(4) [style="width: 0%"]');
    }

    public function testLinksEachCurrencyOfTheProductListToItsProducts(): void
    {
        $this->addProducts(['USD' => 2, 'JPY' => 1]);

        $this->visit('/')
            ->assertSelectorExists('main ul a[href="/products?currency=USD"][title="2 of 3 products, 67%"]')
            ->assertSelectorExists('main ul a[href="/products?currency=EUR"]')
            ->assertSelectorExists('main ul a[href="/products?currency=GBP"]')
            // The product list has no filter for another currency.
            ->assertSelectorCount(3, 'main ul a')
            ->assertSelectorExists('main ul div[title="1 of 3 products, 33%"]')
            ->assertSelectorExists('main a[href="/products"][aria-label="All products"] svg[aria-hidden="true"]');
    }

    public function testShowsAnEmptyCatalog(): void
    {
        $this->visit('/')
            ->assertSelectorTextContains('main [data-total]', '0')
            ->assertSee('0 currencies')
            ->assertSee('No products yet')
            ->assertSelectorTextContains('main dl div:nth-of-type(1) dd', '–')
            ->assertSelectorNotExists('main ul');
    }

    public function testCountsOneProduct(): void
    {
        $this->addProducts(['EUR' => 1]);

        $this->visit('/')
            ->assertSelectorTextContains('main [data-total]', '1')
            ->assertSee('1 currency')
            ->assertSee('Product in the catalog')
            ->assertSelectorTextContains('main dl div:nth-of-type(2) dd', '100%');
    }

    public function testFollowsTheChangesOfTheProducts(): void
    {
        [$first, $second] = $this->addProducts(['USD' => 2, 'EUR' => 1]);

        // The first product moves to another currency, and the second product goes away.
        $this->commandBus->execute(new UpdateProduct($first->id, $first->name, new ProductPrice(999, new CurrencyCode('GBP'))));
        $this->commandBus->execute(new DeleteProduct($second->id));

        $this->visit('/')
            ->assertSelectorTextContains('main [data-total]', '2')
            ->assertSee('2 currencies')
            ->assertSelectorExists('main ul a[href="/products?currency=USD"][title="0 of 2 products, 0%"]')
            ->assertSelectorExists('main ul a[href="/products?currency=EUR"][title="1 of 2 products, 50%"]')
            ->assertSelectorExists('main ul a[href="/products?currency=GBP"][title="1 of 2 products, 50%"]');
    }

    public function testReadsTheProductMetricsAndNotTheProducts(): void
    {
        // These products have no events, so the metrics do not count them.
        $this->em->persist(ProductMother::create(name: 'Keyboard', currency: 'USD'));
        $this->em->persist(ProductMother::create(name: 'Mouse', currency: 'EUR'));
        $this->em->flush();

        $this->visit('/')
            ->assertSelectorTextContains('main [data-total]', '0')
            ->assertSee('No products yet');

        $this->commandBus->execute(new RebuildProductMetrics());

        $this->visit('/')
            ->assertSelectorTextContains('main [data-total]', '2')
            ->assertSee('2 currencies');
    }

    public function testOpensTheFormOfANewProductInAModalThatGoesBackToTheDashboard(): void
    {
        $this->visit('/')
            ->assertSelectorTextContains('main a[href="/products/new?from=dashboard"][data-phem-modal]', 'New product');
    }

    public function testKeepsTheTitleInThePage(): void
    {
        // An event changes the root element only, so the title of the page must be in it.
        $this->visit('/')
            ->assertSelectorTextContains('head title', 'Dashboard · Admin')
            ->assertSelectorExists('#phem-root template[data-phem-head]');
    }

    /**
     * @param array<string, int> $counts the number of products to add for each currency
     *
     * @return list<Product> the new products, in the order of the currencies
     */
    private function addProducts(array $counts): array
    {
        $products = [];

        foreach ($counts as $currency => $count) {
            foreach (range(1, $count) as $number) {
                $products[] = $this->commandBus->execute(new CreateProduct(
                    new ProductName(sprintf('%s product %d', $currency, $number)),
                    new ProductPrice(4999, new CurrencyCode($currency)),
                ));
            }
        }

        return $products;
    }
}
