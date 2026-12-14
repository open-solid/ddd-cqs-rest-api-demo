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
        $this->expectExceptionObject(InvalidProductName::empty());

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

    public function testIgnoresTheOuterWhitespaceInTheLength(): void
    {
        $value = str_repeat('a', 255);

        self::assertSame($value, new ProductName('  '.$value.'  ')->value);
    }

    #[DataProvider('tooLongValues')]
    public function testRejectsAValueLongerThanTheMaximumLength(string $value): void
    {
        $this->expectExceptionObject(InvalidProductName::tooLong(255));

        new ProductName($value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function tooLongValues(): iterable
    {
        yield 'one character too many' => [str_repeat('a', 256)];
        yield 'multibyte characters' => [str_repeat('ñ', 256)];
        yield 'too long after the trim' => [' '.str_repeat('a', 256).' '];
        yield 'much too long' => [str_repeat('a', 1000)];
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
