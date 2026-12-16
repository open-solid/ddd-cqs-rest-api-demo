<?php

namespace Admin\Tests\Presentation\Ui\Product;

use Admin\Tests\AdminKernelTestCase;
use Phem\Attribute\Header;
use Phem\Test\InteractsWithPhem;
use Phem\ToastType;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Run "make phem" first: the test uses the compiled .phem files.
 */
final class NewProductPageTest extends AdminKernelTestCase
{
    use InteractsWithPhem;

    private const string EMPTY_NAME = 'Enter a name.';
    private const string EMPTY_PRICE = 'Enter a price.';
    private const string INVALID_PRICE = 'Enter a number with a maximum of two decimals, such as 19.99.';
    private const string CURRENCY = 'form [data-slot="select"] input';
    private const string CANCEL = 'form button[data-slot="button"][type="button"]';

    protected function setUp(): void
    {
        self::createSchema();
    }

    public function testShowsTheFormInTheLayout(): void
    {
        $this->visit('/products/new')
            ->assertSelectorTextContains('h1', 'New product')
            ->assertSelectorExists('nav a[aria-current="page"][href="/products"]')
            ->assertSelectorExists('form input[name="name"][value=""]')
            ->assertSelectorExists('form input[name="price"][value=""]')
            ->assertState('draft', ['name' => '', 'price' => '', 'currency' => 'USD'], in: 'form')
            ->assertSelectorTextContains('form button[type="submit"]', 'Create product');
    }

    public function testShowsOnlyTheFormInAModal(): void
    {
        $this->visit('/products/new', ['HTTP_'.strtoupper(str_replace('-', '_', Header::MODAL)) => '1'])
            ->assertSelectorTextContains('h1', 'New product')
            ->assertSelectorExists('form input[name="name"]')
            ->assertSelectorNotExists('aside')
            ->assertSelectorNotExists('dialog#confirm');
    }

    public function testCreatesAProductAndGoesToTheList(): void
    {
        $this->visit('/products/new')
            ->fill(self::CURRENCY, 'EUR')
            ->submit('form', ['name' => '  Desk  ', 'price' => '120.5'])
            ->assertRedirect('/products')
            ->assertToast('Product created.', ToastType::Success)
            ->followRedirect()
            ->assertSelectorCount(1, 'tbody tr')
            ->assertSelectorTextContains('tbody th', 'Desk')
            ->assertSee('120.50')
            ->assertSee('EUR');
    }

    #[TestWith(['7', '7.00'])]
    #[TestWith(['19.9', '19.90'])]
    #[TestWith([' 0.05 ', '0.05'])]
    #[TestWith(['012.30', '12.30'])]
    #[TestWith(['0', '0.00'])]
    #[TestWith(['9999999.99', '9,999,999.99'])]
    public function testReadsThePriceInTheMajorUnit(string $price, string $shown): void
    {
        $this->visit('/products/new')
            ->submit('form', ['name' => 'Desk', 'price' => $price])
            ->assertRedirect('/products')
            ->followRedirect()
            ->assertSelectorTextContains('tbody td', $shown);
    }

    public function testRejectsAnEmptyName(): void
    {
        $this->visit('/products/new')
            ->submit('form', ['name' => '   ', 'price' => '10'])
            ->assertNoRedirect()
            ->assertSelectorTextContains('input[name="name"][aria-invalid="true"] + p', self::EMPTY_NAME)
            ->assertSelectorNotExists('input[name="price"][aria-invalid]')
            ->assertState('draft', ['name' => '   ', 'price' => '10', 'currency' => 'USD'], in: 'form');

        $this->assertNoProduct();
    }

    public function testRejectsANameThatIsTooLong(): void
    {
        $this->visit('/products/new')
            ->submit('form', ['name' => str_repeat('a', 256), 'price' => '10'])
            ->assertNoRedirect()
            ->assertSelectorTextContains('input[name="name"][aria-invalid="true"] + p', 'The name cannot be longer than 255 characters.');

        $this->assertNoProduct();
    }

    #[TestWith([''])]
    #[TestWith(['  '])]
    public function testRejectsAnEmptyPrice(string $price): void
    {
        $this->visit('/products/new')
            ->submit('form', ['name' => 'Desk', 'price' => $price])
            ->assertNoRedirect()
            ->assertSelectorTextContains('input[name="price"][aria-invalid="true"] + p', self::EMPTY_PRICE)
            ->assertSelectorNotExists('input[name="name"][aria-invalid]');

        $this->assertNoProduct();
    }

    #[TestWith(['abc'])]
    #[TestWith(['1.234'])]
    #[TestWith(['1,5'])]
    #[TestWith(['1e3'])]
    #[TestWith(['.5'])]
    #[TestWith(['5.'])]
    #[TestWith(['-0.01'])]
    #[TestWith(['+5'])]
    public function testRejectsATextThatIsNotAPrice(string $price): void
    {
        $this->visit('/products/new')
            ->submit('form', ['name' => 'Desk', 'price' => $price])
            ->assertNoRedirect()
            ->assertSelectorTextContains('input[name="price"][aria-invalid="true"] + p', self::INVALID_PRICE)
            ->assertSelectorNotExists('input[name="name"][aria-invalid]');

        $this->assertNoProduct();
    }

    #[TestWith(['10000000'])]
    #[TestWith(['10000000.00'])]
    #[TestWith(['99999999999999999999'])]
    public function testRejectsAPriceThatIsTooLarge(string $price): void
    {
        $this->visit('/products/new')
            ->submit('form', ['name' => 'Desk', 'price' => $price])
            ->assertNoRedirect()
            ->assertSelectorTextContains('input[name="price"] + p', 'The price cannot be more than 9999999.99.');

        $this->assertNoProduct();
    }

    public function testRejectsACurrencyThatIsNotACode(): void
    {
        $this->visit('/products/new')
            ->fill(self::CURRENCY, 'euro')
            ->submit('form', ['name' => 'Desk', 'price' => '10'])
            ->assertNoRedirect()
            ->assertSee('Select a currency.')
            ->assertSelectorNotExists('input[name="name"][aria-invalid]')
            ->assertSelectorNotExists('input[name="price"][aria-invalid]');

        $this->assertNoProduct();
    }

    public function testShowsTheErrorOfEachFieldAndRemovesThemAfterAValidSubmit(): void
    {
        $this->visit('/products/new')
            ->submit('form', ['name' => '', 'price' => 'abc'])
            ->assertSee(self::EMPTY_NAME)
            ->assertSee(self::INVALID_PRICE)
            ->submit('form', ['name' => 'Desk', 'price' => 'abc'])
            ->assertDontSee(self::EMPTY_NAME)
            ->assertSee(self::INVALID_PRICE)
            ->submit('form', ['name' => 'Desk', 'price' => '10'])
            ->assertRedirect('/products');
    }

    public function testCancelGoesToTheList(): void
    {
        $this->visit('/products/new')
            ->fill('input[name="name"]', 'Desk')
            ->click(self::CANCEL)
            ->assertRedirect('/products');

        $this->assertNoProduct();
    }

    public function testGoesBackToTheDashboardThatOpenedTheForm(): void
    {
        $this->visit('/products/new?from=dashboard')
            ->click(self::CANCEL)
            ->assertRedirect('/');

        $this->visit('/products/new?from=dashboard')
            ->submit('form', ['name' => 'Desk', 'price' => '10'])
            ->assertRedirect('/')
            ->assertToast('Product created.', ToastType::Success)
            ->followRedirect()
            ->assertSelectorTextContains('main [data-total]', '1');
    }

    private function assertNoProduct(): void
    {
        $this->visit('/products')->assertSee('No products found');
    }
}
