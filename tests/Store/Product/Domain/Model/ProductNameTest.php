<?php

namespace App\Tests\Store\Product\Domain\Model;

use App\Store\Product\Domain\Error\InvalidProductName;
use App\Store\Product\Domain\Model\ProductName;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProductNameTest extends TestCase
{
    public function testHoldsTheValue(): void
    {
        $name = new ProductName('Keyboard');

        self::assertSame('Keyboard', $name->value);
        self::assertSame('Keyboard', (string) $name);
    }

    public function testTrimsTheValue(): void
    {
        self::assertSame('Keyboard', new ProductName("  Keyboard\n")->value);
    }

    #[DataProvider('emptyValues')]
    public function testRejectsAnEmptyValue(string $value): void
    {
        $this->expectException(InvalidProductName::class);
        $this->expectExceptionMessage('The product name cannot be empty.');

        new ProductName($value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function emptyValues(): iterable
    {
        yield 'empty' => [''];
        yield 'spaces' => ['   '];
        yield 'whitespace' => ["\t\n"];
    }

    public function testAcceptsAValueOfTheMaximumLength(): void
    {
        $value = str_repeat('a', 255);

        self::assertSame($value, new ProductName($value)->value);
    }

    public function testCountsCharactersNotBytes(): void
    {
        $value = str_repeat('ñ', 255);

        self::assertSame($value, new ProductName($value)->value);
    }

    public function testRejectsAValueLongerThanTheMaximumLength(): void
    {
        $this->expectException(InvalidProductName::class);
        $this->expectExceptionMessage('The product name cannot be longer than 255 characters.');

        new ProductName(str_repeat('a', 256));
    }

    public function testEqualsANameWithTheSameValue(): void
    {
        self::assertTrue(new ProductName('Keyboard')->equals(new ProductName(' Keyboard ')));
    }

    public function testDoesNotEqualANameWithADifferentValue(): void
    {
        self::assertFalse(new ProductName('Keyboard')->equals(new ProductName('keyboard')));
    }
}
