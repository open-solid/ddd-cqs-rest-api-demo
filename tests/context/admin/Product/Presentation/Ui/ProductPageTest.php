<?php

namespace Admin\Tests\Product\Presentation\Ui;

use Admin\Tests\AdminKernelTestCase;
use App\Store\Product\Domain\Model\ProductId;
use App\Tests\Store\Product\Domain\Model\ProductMother;
use Phem\Test\InteractsWithPhem;
use Phem\ToastType;

/**
 * Run "make phem" first: the test uses the compiled .phem files.
 */
final class ProductPageTest extends AdminKernelTestCase
{
    use InteractsWithPhem;

    private string $id;
    private string $createdAt;

    protected function setUp(): void
    {
        $em = self::createSchema();
        $product = ProductMother::create(name: 'Keyboard', amount: 123456, currency: 'EUR');
        $em->persist($product);
        $em->persist(ProductMother::create(name: 'Mouse'));
        $em->flush();
        $em->clear();

        $this->id = $product->id->value;
        $this->createdAt = $product->createdAt->format('Y-m-d H:i');
    }

    public function testShowsTheDetailsOfTheProduct(): void
    {
        $this->visit('/products/'.$this->id)
            ->assertSelectorTextContains('h1', 'Keyboard')
            ->assertSelectorExists('nav a[aria-current="page"][href="/products"]')
            ->assertSelectorCount(5, 'dl dt')
            ->assertSelectorTextContains('dl div:nth-of-type(1) dd', 'Keyboard')
            ->assertSelectorTextContains('dl div:nth-of-type(2) dd', '1,234.56')
            ->assertSelectorTextContains('dl div:nth-of-type(3) dd', 'EUR')
            ->assertSelectorTextContains('dl div:nth-of-type(4) dd', $this->createdAt)
            ->assertSelectorTextContains('dl div:nth-of-type(5) dd', $this->id)
            ->assertDontSee('Mouse');
    }

    public function testLinksToTheListAndToTheFormInAModal(): void
    {
        $this->visit('/products/'.$this->id)
            ->assertSelectorExists('main a[href="/products"]')
            ->assertSelectorTextContains(sprintf('main a[href="/products/%s/edit"][data-phem-modal]', $this->id), 'Edit');
    }

    public function testAsksToConfirmTheDelete(): void
    {
        $this->visit('/products/'.$this->id)
            ->assertSelectorTextContains('main button[data-controller="phem-confirm"][data-phem-confirm-dialog-value="#confirm"]', 'Delete')
            ->assertSelectorExists('main button[data-phem-confirm-message-value="Delete the product “Keyboard”?"][data-phem-confirm-accept-value="Delete"]')
            ->assertSelectorExists('dialog#confirm button[value="confirm"]')
            ->assertSelectorExists('dialog#confirm button[value="cancel"]');
    }

    public function testDeletesTheProductAndGoesToTheList(): void
    {
        $this->visit('/products/'.$this->id)
            ->click('main button[data-controller="phem-confirm"]')
            ->assertRedirect('/products')
            ->assertToast('Product deleted.', ToastType::Success)
            ->followRedirect()
            ->assertSelectorCount(1, 'tbody tr')
            ->assertSee('Mouse')
            ->assertDontSee('Keyboard');
    }

    public function testADeletedProductIsNotFound(): void
    {
        $this->visit('/products/'.$this->id)->click('main button[data-controller="phem-confirm"]');

        $this->visit('/products/'.$this->id)->assertStatus(404);
    }

    public function testAProductThatDoesNotExistIsNotFound(): void
    {
        $this->visit('/products/'.ProductId::generate()->value)->assertStatus(404);
    }

    public function testAnIdThatIsNotAUuidIsNotFound(): void
    {
        $this->visit('/products/keyboard')->assertStatus(404);
    }

    public function testAnIdWithTheFormOfAUuidThatIsNotValidIsNotFound(): void
    {
        $this->visit('/products/aaaaaaaa-aaaa-aaaa-0aaa-aaaaaaaaaaaa')->assertStatus(404);
    }

    public function testTheDeleteIsNotFoundWhenAnotherUserDeletedTheProductFirst(): void
    {
        $first = $this->visit('/products/'.$this->id);
        $second = $this->visit('/products/'.$this->id);

        $first->click('main button[data-controller="phem-confirm"]')->assertRedirect('/products');

        $second->click('main button[data-controller="phem-confirm"]')
            ->assertStatus(404)
            ->assertNoRedirect();
    }
}
