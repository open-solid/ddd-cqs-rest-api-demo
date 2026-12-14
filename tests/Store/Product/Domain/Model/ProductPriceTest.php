<?php

namespace App\Tests\Store\Product\Domain\Model;

use App\Shared\Core\Domain\Model\CurrencyCode;
use App\Store\Product\Domain\Error\InvalidProductPrice;
use App\Store\Product\Domain\Model\ProductPrice;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProductPriceTest extends TestCase
{
    public function testHoldsTheAmountAndTheCurrency(): void
    {
        $price = new ProductPrice(4999, new CurrencyCode('USD'));

        self::assertSame(4999, $price->amount);
        self::assertSame('USD', $price->currency->value);
    }

    public function testAcceptsAZeroAmount(): void
    {
        self::assertSame(0, new ProductPrice(0, new CurrencyCode('USD'))->amount);
    }

    #[DataProvider('negativeAmounts')]
    public function testRejectsANegativeAmount(int $amount): void
    {
        $this->expectExceptionObject(InvalidProductPrice::negativeAmount());

        new ProductPrice($amount, new CurrencyCode('USD'));
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function negativeAmounts(): iterable
    {
        yield 'minus one' => [-1];
        yield 'large negative' => [-4999];
        yield 'minimum integer' => [\PHP_INT_MIN];
    }

    public function testEqualsAPriceWithTheSameAmountAndCurrency(): void
    {
        self::assertTrue(new ProductPrice(4999, new CurrencyCode('USD'))->equals(new ProductPrice(4999, new CurrencyCode('USD'))));
    }

    #[DataProvider('differentPrices')]
    public function testDoesNotEqualADifferentPrice(ProductPrice $other): void
    {
        self::assertFalse(new ProductPrice(4999, new CurrencyCode('USD'))->equals($other));
    }

    /**
     * @return iterable<string, array{ProductPrice}>
     */
    public static function differentPrices(): iterable
    {
        yield 'different amount' => [new ProductPrice(5999, new CurrencyCode('USD'))];
        yield 'different currency' => [new ProductPrice(4999, new CurrencyCode('EUR'))];
    }
}
