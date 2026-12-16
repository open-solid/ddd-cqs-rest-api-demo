<?php

namespace Admin\Tests\Product\Presentation\Ui;

use Admin\Tests\AdminKernelTestCase;
use App\Store\Product\Domain\Model\ProductId;
use App\Tests\Store\Product\Domain\Model\ProductMother;
use Phem\Test\InteractsWithPhem;
use Phem\ToastType;

/**
 * Renders the page through the kernel, with the products of the test database. Run
 * "make phem" first: the test uses the compiled .phem files.
 */
final class ProductsPageTest extends AdminKernelTestCase
{
    use InteractsWithPhem;

    private string $mouseId;

    protected function setUp(): void
    {
        $em = self::createSchema();

        foreach (range(1, 12) as $number) {
            $em->persist(ProductMother::create(name: sprintf('Keyboard %02d', $number), currency: 'USD'));
        }

        $this->mouseId = ProductId::generate()->value;
        $em->persist(ProductMother::create(new ProductId($this->mouseId), name: 'Mouse', amount: 1950, currency: 'EUR'));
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

    public function testLinksToTheFormOfANewProductInAModal(): void
    {
        $this->visit('/products')
            ->assertSelectorTextContains('main a[href="/products/new"][data-phem-modal]', 'New product');
    }

    public function testLinksEachProductToItsPageAndToItsFormInAModal(): void
    {
        $this->visit('/products?q=Mouse')
            ->assertSelectorTextContains(sprintf('tbody th a[href="/products/%s"]', $this->mouseId), 'Mouse')
            ->assertSelectorExists(sprintf('tbody a[href="/products/%s/edit?from=list"][data-phem-modal][aria-label="Edit Mouse"]', $this->mouseId));
    }

    public function testEachButtonThatShowsOnlyAnIconHasAName(): void
    {
        $this->visit('/products?q=Mouse')
            ->assertSelectorExists('tbody a[aria-label="Edit Mouse"][title="Edit"] svg[aria-hidden="true"]')
            ->assertSelectorExists('tbody button[aria-label="Delete Mouse"][title="Delete"] svg[aria-hidden="true"]')
            ->assertSelectorExists('nav[aria-label="Pages"] button[aria-label="Previous page"] svg[aria-hidden="true"]')
            ->assertSelectorExists('nav[aria-label="Pages"] button[aria-label="Next page"] svg[aria-hidden="true"]');
    }

    public function testAsksToConfirmTheDeleteOfAProduct(): void
    {
        $this->visit('/products?q=Mouse')
            ->assertSelectorExists('tbody button[data-controller="phem-confirm"][data-phem-confirm-dialog-value="#confirm"][data-phem-confirm-accept-value="Delete"]')
            ->assertSelectorExists('tbody button[data-phem-confirm-message-value="Delete the product “Mouse”?"]')
            ->assertSelectorExists('dialog#confirm button[value="confirm"]');
    }

    public function testDeletesAProductAndKeepsTheSearch(): void
    {
        $page = $this->visit('/products?q=Mouse')
            ->click('tbody button[aria-label="Delete Mouse"]')
            ->assertToast('Product deleted.', ToastType::Success)
            ->assertQuery('q', 'Mouse')
            ->assertSee('No products found');

        $page->visit('/products')->assertSee('1–10 of 12 products');
    }

    public function testGoesToThePageBeforeWhenTheDeleteEmptiesThePage(): void
    {
        $this->visit('/products?q=Keyboard&page=2')
            ->click('tbody button[aria-label="Delete Keyboard 11"]')
            ->assertQuery('page', '2')
            ->assertSee('11–11 of 11 products')
            ->click('tbody button[aria-label="Delete Keyboard 12"]')
            ->assertToast('Product deleted.', ToastType::Success)
            ->assertQuery('page', null)
            ->assertSee('1–10 of 10 products');
    }

    public function testLoadsThePageAgainWhenAnotherUserDeletedTheProductFirst(): void
    {
        $first = $this->visit('/products?q=Mouse');
        $second = $this->visit('/products?q=Mouse');

        $first->click('tbody button[aria-label="Delete Mouse"]')->assertToast('Product deleted.');

        $second->assertSee('Mouse')
            ->click('tbody button[aria-label="Delete Mouse"]')
            ->assertReload();

        $second->visit('/products?q=Mouse')->assertSee('No products found');
    }
}
