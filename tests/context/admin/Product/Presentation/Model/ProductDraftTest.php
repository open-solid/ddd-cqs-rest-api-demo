<?php

namespace Admin\Tests\Product\Presentation\Model;

use Admin\Product\Presentation\Model\ProductDraft;
use App\Tests\Store\Product\Domain\Model\ProductMother;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class ProductDraftTest extends TestCase
{
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        $this->validator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
    }

    public function testANewDraftIsEmpty(): void
    {
        $draft = new ProductDraft();

        self::assertSame('', $draft->name);
        self::assertSame('', $draft->price);
        self::assertSame('', $draft->currency);
    }

    #[TestWith([4999, '49.99'])]
    #[TestWith([50000, '500.00'])]
    #[TestWith([5, '0.05'])]
    #[TestWith([0, '0.00'])]
    #[TestWith([999999999, '9999999.99'])]
    public function testHasTheValuesOfAProduct(int $amount, string $price): void
    {
        $draft = ProductDraft::of(ProductMother::create(name: 'Camera', amount: $amount, currency: 'JPY'));

        self::assertSame('Camera', $draft->name);
        self::assertSame($price, $draft->price);
        self::assertSame('JPY', $draft->currency);
        self::assertSame($amount, $draft->amount());
        self::assertSame([], $this->errors($draft));
    }

    #[TestWith(['7', 700])]
    #[TestWith(['19.9', 1990])]
    #[TestWith(['19.99', 1999])]
    #[TestWith([' 0.05 ', 5])]
    #[TestWith(['012.30', 1230])]
    #[TestWith(['0', 0])]
    #[TestWith(['9999999.99', 999999999])]
    public function testGivesTheAmountInTheMinorUnit(string $price, int $amount): void
    {
        $draft = self::draft(price: $price);

        self::assertSame([], $this->errors($draft));
        self::assertSame($amount, $draft->amount());
    }

    #[TestWith(['Desk'])]
    #[TestWith(['  Desk  '])]
    public function testAcceptsAName(string $name): void
    {
        self::assertSame([], $this->errors(self::draft(name: $name)));
    }

    public function testAcceptsANameOfTheMaximumLength(): void
    {
        self::assertSame([], $this->errors(self::draft(name: ' '.str_repeat('a', 255).' ')));
    }

    #[TestWith([''])]
    #[TestWith(['   '])]
    public function testRejectsAnEmptyName(string $name): void
    {
        self::assertSame(['name' => 'Enter a name.'], $this->errors(self::draft(name: $name)));
    }

    public function testRejectsANameThatIsTooLong(): void
    {
        self::assertSame(
            ['name' => 'The name cannot be longer than 255 characters.'],
            $this->errors(self::draft(name: str_repeat('a', 256))),
        );
    }

    #[TestWith([''])]
    #[TestWith(['  '])]
    public function testRejectsAnEmptyPrice(string $price): void
    {
        self::assertSame(['price' => 'Enter a price.'], $this->errors(self::draft(price: $price)));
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
        self::assertSame(
            ['price' => 'Enter a number with a maximum of two decimals, such as 19.99.'],
            $this->errors(self::draft(price: $price)),
        );
    }

    #[TestWith(['10000000'])]
    #[TestWith(['10000000.00'])]
    #[TestWith([' 10000000 '])]
    #[TestWith(['99999999999999999999'])]
    public function testRejectsAPriceThatIsTooLarge(string $price): void
    {
        self::assertSame(
            ['price' => 'The price cannot be more than 9999999.99.'],
            $this->errors(self::draft(price: $price)),
        );
    }

    #[TestWith([''])]
    #[TestWith(['euro'])]
    #[TestWith(['usd'])]
    #[TestWith(['US'])]
    #[TestWith(['USDX'])]
    public function testRejectsACurrencyThatIsNotACode(string $currency): void
    {
        self::assertSame(['currency' => 'Select a currency.'], $this->errors(self::draft(currency: $currency)));
    }

    public function testGivesOneErrorForEachField(): void
    {
        self::assertSame(
            ['name' => 'Enter a name.', 'price' => 'Enter a price.', 'currency' => 'Select a currency.'],
            $this->errors(self::draft(name: '', price: '', currency: '')),
        );
    }

    private static function draft(string $name = 'Desk', string $price = '10', string $currency = 'USD'): ProductDraft
    {
        $draft = new ProductDraft();
        $draft->name = $name;
        $draft->price = $price;
        $draft->currency = $currency;

        return $draft;
    }

    /**
     * @return array<string, string> the message of each violation, by property path
     */
    private function errors(ProductDraft $draft): array
    {
        $errors = [];

        foreach ($this->validator->validate($draft) as $violation) {
            self::assertArrayNotHasKey($violation->getPropertyPath(), $errors, 'A field has one error at a time.');
            $errors[$violation->getPropertyPath()] = (string) $violation->getMessage();
        }

        return $errors;
    }
}
