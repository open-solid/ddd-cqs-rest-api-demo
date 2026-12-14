<?php

namespace Admin\Tests\Presentation\Product;

use App\Tests\Store\Product\Domain\Model\ProductMother;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Phem\Test\InteractsWithPhem;
use Admin\Tests\AdminKernelTestCase;

/**
 * Renders the page through the kernel, with the products of the test database. Run
 * "make phem" first: the test uses the compiled .phem files.
 */
final class ProductsPageTest extends AdminKernelTestCase
{
    use InteractsWithPhem;

    protected function setUp(): void
    {
        // DAMADoctrineTestBundle rolls the schema and the products back after each test.
        $em = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $em);
        new SchemaTool($em)->updateSchema($em->getMetadataFactory()->getAllMetadata());

        foreach (range(1, 12) as $number) {
            $em->persist(ProductMother::create(name: sprintf('Keyboard %02d', $number), currency: 'USD'));
        }

        $em->persist(ProductMother::create(name: 'Mouse', amount: 1950, currency: 'EUR'));
        $em->flush();
        $em->clear();
    }

    public function testShowsTheFirstPageOfTheProducts(): void
    {
        $this->visit('/products')
            ->assertSelectorTextContains('h1', 'Products')
            ->assertSelectorExists('nav a[aria-current="page"][href="/products"]')
            ->assertSelectorCount(10, 'tbody tr')
            ->assertSee('Keyboard 01')
            ->assertDontSee('Keyboard 11')
            ->assertSee('1–10 of 13 products')
            ->assertSee('Page 1 of 2');
    }

    public function testChangesThePage(): void
    {
        $page = $this->visit('/products')
            ->click('nav[aria-label="Pages"] button:last-of-type')
            ->assertQuery('page', '2')
            ->assertSelectorCount(3, 'tbody tr')
            ->assertSee('Mouse')
            ->assertSee('11–13 of 13 products');

        $page->click('nav[aria-label="Pages"] button:first-of-type')
            ->assertQuery('page', null)
            ->assertSee('Keyboard 01');
    }

    public function testSearchesByNameAndGoesBackToTheFirstPage(): void
    {
        $this->visit('/products?page=2')
            ->change('input[type=search]', 'Mouse')
            ->assertQuery('q', 'Mouse')
            ->assertQuery('page', null)
            ->assertSelectorCount(1, 'tbody tr')
            ->assertSee('19.50')
            ->assertSee('1–1 of 1 product');
    }

    public function testFiltersByCurrencyFromTheUrl(): void
    {
        $this->visit('/products?currency=EUR')
            ->assertSelectorCount(1, 'tbody tr')
            ->assertSee('Mouse')
            ->assertDontSee('Keyboard');
    }

    public function testClearsTheFilters(): void
    {
        $this->visit('/products?q=Mouse&currency=EUR')
            ->assertSelectorCount(1, 'tbody tr')
            ->click('[role=search] > button')
            ->assertQuery('q', null)
            ->assertQuery('currency', null)
            ->assertSelectorCount(10, 'tbody tr');
    }

    public function testShowsAMessageWhenNoProductMatches(): void
    {
        $this->visit('/products?q=Monitor')
            ->assertSee('No products found')
            ->assertSelectorNotExists('table');
    }

    public function testIgnoresTheInvalidValuesOfTheUrl(): void
    {
        $this->visit('/products?currency=zz&page=-4')
            ->assertSelectorCount(10, 'tbody tr')
            ->assertSee('Page 1 of 2');
    }

    public function testOffersTheFirstPageAfterTheLastPage(): void
    {
        $this->visit('/products?page=9')
            ->assertSee('Page 9 has no products')
            ->click('section[aria-label="Products"] button')
            ->assertQuery('page', null)
            ->assertSee('Page 1 of 2');
    }
}
