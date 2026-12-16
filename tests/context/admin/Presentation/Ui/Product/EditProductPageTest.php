<?php

namespace Admin\Tests\Presentation\Ui\Product;

use Admin\Tests\AdminKernelTestCase;
use App\Store\Product\Domain\Model\ProductId;
use App\Tests\Store\Product\Domain\Model\ProductMother;
use Doctrine\ORM\EntityManagerInterface;
use Phem\Attribute\Header;
use Phem\Test\InteractsWithPhem;
use Phem\ToastType;

/**
 * Run "make phem" first: the test uses the compiled .phem files.
 */
final class EditProductPageTest extends AdminKernelTestCase
{
    use InteractsWithPhem;

    private const string CURRENCY = 'form [data-slot="select"] input';
    private const string CANCEL = 'form button[data-slot="button"][type="button"]';

    private EntityManagerInterface $em;
    private string $id;

    protected function setUp(): void
    {
        $this->em = self::createSchema();
        $this->id = $this->createProduct(name: 'Keyboard', amount: 4999, currency: 'USD');
    }

    public function testShowsTheValuesOfTheProduct(): void
    {
        $this->visit($this->url())
            ->assertSelectorTextContains('h1', 'Edit product')
            ->assertSelectorExists('nav a[aria-current="page"][href="/products"]')
            ->assertSelectorExists('form input[name="name"][value="Keyboard"]')
            ->assertSelectorExists('form input[name="price"][value="49.99"]')
            ->assertState('draft', ['name' => 'Keyboard', 'price' => '49.99', 'currency' => 'USD'], in: 'form')
            ->assertSelectorTextContains('form button[type="submit"]', 'Save changes');
    }

    public function testShowsOnlyTheFormInAModal(): void
    {
        $this->visit($this->url(), ['HTTP_'.strtoupper(str_replace('-', '_', Header::MODAL)) => '1'])
            ->assertSelectorExists('form input[name="name"][value="Keyboard"]')
            ->assertSelectorNotExists('aside');
    }

    public function testKeepsACurrencyThatIsNotInTheList(): void
    {
        $id = $this->createProduct(name: 'Camera', amount: 50000, currency: 'JPY');

        $this->visit($this->url($id))
            ->assertState('draft', ['name' => 'Camera', 'price' => '500.00', 'currency' => 'JPY'], in: 'form')
            ->assertSelectorExists('form [data-slot="select-item"][data-value="JPY"]')
            ->assertSelectorExists('form [data-slot="select-item"][data-value="USD"]');
    }

    public function testKeepsTheCurrencyOfTheProductAsAnOptionAfterAnotherChoice(): void
    {
        $id = $this->createProduct(name: 'Camera', amount: 50000, currency: 'JPY');

        $this->visit($this->url($id))
            ->fill(self::CURRENCY, 'USD')
            ->submit('form', ['name' => ''])
            ->assertNoRedirect()
            ->assertState('draft', ['name' => '', 'price' => '500.00', 'currency' => 'USD'], in: 'form')
            ->assertSelectorExists('form [data-slot="select-item"][data-value="JPY"]');
    }

    public function testSavesTheProductAndGoesToItsPage(): void
    {
        $this->visit($this->url())
            ->fill(self::CURRENCY, 'GBP')
            ->submit('form', ['name' => 'Mechanical keyboard', 'price' => '59.5'])
            ->assertRedirect('/products/'.$this->id)
            ->assertToast('Product saved.', ToastType::Success)
            ->followRedirect()
            ->assertSelectorTextContains('h1', 'Mechanical keyboard')
            ->assertSee('59.50')
            ->assertSee('GBP');
    }

    public function testGoesToTheListWhenTheListOpenedTheForm(): void
    {
        $this->visit($this->url().'?from=list')
            ->submit('form', ['name' => 'Mechanical keyboard'])
            ->assertRedirect('/products')
            ->followRedirect()
            ->assertSee('Mechanical keyboard')
            ->assertSee('49.99');
    }

    public function testGoesToThePageOfTheProductForAnotherValueOfFrom(): void
    {
        $this->visit($this->url().'?from=elsewhere')
            ->submit('form', ['name' => 'Mechanical keyboard'])
            ->assertRedirect('/products/'.$this->id);
    }

    public function testRejectsValuesThatAreNotValidAndKeepsTheProduct(): void
    {
        $this->visit($this->url())
            ->submit('form', ['name' => '', 'price' => '1.999'])
            ->assertNoRedirect()
            ->assertSelectorTextContains('input[name="name"][aria-invalid="true"] + p', 'Enter a name.')
            ->assertSelectorExists('input[name="price"][aria-invalid="true"]');

        $this->visit('/products/'.$this->id)
            ->assertSelectorTextContains('h1', 'Keyboard')
            ->assertSee('49.99');
    }

    public function testCancelGoesToThePageOfTheProduct(): void
    {
        $this->visit($this->url())
            ->fill('input[name="name"]', 'Mechanical keyboard')
            ->click(self::CANCEL)
            ->assertRedirect('/products/'.$this->id)
            ->followRedirect()
            ->assertSelectorTextContains('h1', 'Keyboard');
    }

    public function testCancelGoesToTheListWhenTheListOpenedTheForm(): void
    {
        $this->visit($this->url().'?from=list')
            ->click(self::CANCEL)
            ->assertRedirect('/products');
    }

    public function testGoesToTheListWithAnErrorWhenAnotherUserDeletedTheProduct(): void
    {
        $page = $this->visit($this->url());

        $this->visit('/products/'.$this->id)->click('main button[data-controller="phem-confirm"]');

        $page->submit('form', ['name' => 'Mechanical keyboard'])
            ->assertRedirect('/products')
            ->assertToast('The product does not exist.', ToastType::Error);
    }

    public function testAProductThatDoesNotExistIsNotFound(): void
    {
        $this->visit($this->url(ProductId::generate()->value))->assertStatus(404);
    }

    public function testAnIdThatIsNotAUuidIsNotFound(): void
    {
        $this->visit('/products/keyboard/edit')->assertStatus(404);
    }

    private function url(?string $id = null): string
    {
        return sprintf('/products/%s/edit', $id ?? $this->id);
    }

    private function createProduct(string $name, int $amount, string $currency): string
    {
        $product = ProductMother::create(name: $name, amount: $amount, currency: $currency);
        $this->em->persist($product);
        $this->em->flush();
        $this->em->clear();

        return $product->id->value;
    }
}
