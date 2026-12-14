<?php

namespace App\Tests\Shared\Core\Domain\Model;

use App\Shared\Core\Domain\Error\InvalidSearchTerm;
use App\Shared\Core\Domain\Model\SearchTerm;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SearchTermTest extends TestCase
{
    public function testHoldsTheValue(): void
    {
        $term = new SearchTerm('key');

        self::assertSame('key', $term->value);
        self::assertSame('key', (string) $term);
    }

    public function testTrimsTheValue(): void
    {
        self::assertSame('key', new SearchTerm("  key\n")->value);
    }

    #[DataProvider('emptyValues')]
    public function testRejectsAnEmptyValue(string $value): void
    {
        $this->expectExceptionObject(InvalidSearchTerm::empty());

        new SearchTerm($value);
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
        $value = str_repeat('ñ', SearchTerm::MAX_LENGTH);

        self::assertSame($value, new SearchTerm($value)->value);
    }

    #[DataProvider('tooLongValues')]
    public function testRejectsAValueLongerThanTheMaximumLength(string $value): void
    {
        $this->expectExceptionObject(InvalidSearchTerm::tooLong(100));

        new SearchTerm($value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function tooLongValues(): iterable
    {
        yield 'one character too many' => [str_repeat('a', 101)];
        yield 'multibyte characters' => [str_repeat('ñ', 101)];
        yield 'too long after the trim' => [' '.str_repeat('a', 101).' '];
    }

    public function testEqualsATermWithTheSameValue(): void
    {
        self::assertTrue(new SearchTerm('key')->equals(new SearchTerm(' key ')));
    }

    public function testDoesNotEqualATermWithADifferentValue(): void
    {
        self::assertFalse(new SearchTerm('key')->equals(new SearchTerm('Key')));
    }
}
