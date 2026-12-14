<?php

namespace App\Tests\Store\Product\Domain\Model;

use App\Store\Product\Domain\Error\InvalidProductPrice;
use App\Store\Product\Domain\Model\ProductPrice;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProductPriceTest extends TestCase
{
    public function testHoldsTheAmountAndTheCurrency(): void
    {
        $price = new ProductPrice(4999, 'USD');

        self::assertSame(4999, $price->amount);
        self::assertSame('USD', $price->currency);
    }

    public function testAcceptsAZeroAmount(): void
    {
        self::assertSame(0, new ProductPrice(0, 'USD')->amount);
    }

    public function testRejectsANegativeAmount(): void
    {
        $this->expectException(InvalidProductPrice::class);
        $this->expectExceptionMessage('The price amount cannot be negative.');

        new ProductPrice(-1, 'USD');
    }

    #[DataProvider('invalidCurrencies')]
    public function testRejectsAnInvalidCurrency(string $currency): void
    {
        $this->expectException(InvalidProductPrice::class);
        $this->expectExceptionMessage(sprintf('The currency "%s" is not a valid ISO 4217 code.', $currency));

        new ProductPrice(4999, $currency);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidCurrencies(): iterable
    {
        yield 'empty' => [''];
        yield 'lowercase' => ['usd'];
        yield 'too short' => ['US'];
        yield 'too long' => ['USDT'];
        yield 'digits' => ['US1'];
        yield 'trailing newline' => ["USD\n"];
    }

    public function testEqualsAPriceWithTheSameAmountAndCurrency(): void
    {
        self::assertTrue(new ProductPrice(4999, 'USD')->equals(new ProductPrice(4999, 'USD')));
    }

    #[DataProvider('differentPrices')]
    public function testDoesNotEqualADifferentPrice(ProductPrice $other): void
    {
        self::assertFalse(new ProductPrice(4999, 'USD')->equals($other));
    }

    /**
     * @return iterable<string, array{ProductPrice}>
     */
    public static function differentPrices(): iterable
    {
        yield 'different amount' => [new ProductPrice(5999, 'USD')];
        yield 'different currency' => [new ProductPrice(4999, 'EUR')];
    }
}
