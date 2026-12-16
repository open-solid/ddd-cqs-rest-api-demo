<?php

namespace Admin\Product\Presentation\Model;

use App\Store\Product\Domain\Model\Product;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The values of the product form, as the user enters them. The constraints are the rules of the
 * form: they give the messages that the form shows. The domain value objects check their own
 * rules again when the form saves.
 */
final class ProductDraft
{
    #[Assert\NotBlank(message: 'Enter a name.', normalizer: 'trim')]
    #[Assert\Length(max: 255, maxMessage: 'The name cannot be longer than {{ limit }} characters.', normalizer: 'trim')]
    public string $name = '';

    /** The price in the major unit of the currency, such as '19.99'. */
    #[Assert\Sequentially([
        new Assert\NotBlank(message: 'Enter a price.', normalizer: 'trim'),
        new Assert\Regex('/^\d+(\.\d{1,2})?$/D', message: 'Enter a number with a maximum of two decimals, such as 19.99.', normalizer: 'trim'),
        new Assert\LessThan(10_000_000, message: 'The price cannot be more than 9999999.99.'),
    ])]
    public string $price = '';

    /** The form sets the first currency of its select for a new product. */
    #[Assert\NotBlank(message: 'Select a currency.')]
    #[Assert\Regex('/^[A-Z]{3}$/D', message: 'Select a currency.')]
    public string $currency = '';

    public static function of(Product $product): self
    {
        $draft = new self();
        $draft->name = $product->name->value;
        $draft->price = number_format($product->price->amount / 100, 2, '.', '');
        $draft->currency = $product->price->currency->value;

        return $draft;
    }

    /**
     * The price in the minor unit of the currency: '19.9' gives 1990. The text has no float
     * step, so the amount is exact. Call it for a valid draft only.
     */
    public function amount(): int
    {
        [$major, $minor] = explode('.', trim($this->price)) + [1 => ''];

        return (int) $major * 100 + (int) str_pad($minor, 2, '0');
    }
}
