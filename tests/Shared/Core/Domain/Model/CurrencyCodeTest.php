<?php

namespace App\Tests\Shared\Core\Domain\Model;

use App\Shared\Core\Domain\Error\InvalidCurrencyCode;
use App\Shared\Core\Domain\Model\CurrencyCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CurrencyCodeTest extends TestCase
{
    public function testHoldsTheValue(): void
    {
        $code = new CurrencyCode('USD');

        self::assertSame('USD', $code->value);
        self::assertSame('USD', (string) $code);
    }

    #[DataProvider('invalidValues')]
    public function testRejectsAValueThatIsNotAnIso4217Code(string $value): void
    {
        $this->expectExceptionObject(InvalidCurrencyCode::notIso4217($value));

        new CurrencyCode($value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidValues(): iterable
    {
        yield 'empty' => [''];
        yield 'lowercase' => ['usd'];
        yield 'too short' => ['US'];
        yield 'too long' => ['USDT'];
        yield 'digits' => ['U5D'];
        yield 'outer space' => [' USD'];
        yield 'line break at the end' => ["USD\n"];
    }

    public function testEqualsACodeWithTheSameValue(): void
    {
        self::assertTrue(new CurrencyCode('USD')->equals(new CurrencyCode('USD')));
    }

    public function testDoesNotEqualACodeWithADifferentValue(): void
    {
        self::assertFalse(new CurrencyCode('USD')->equals(new CurrencyCode('EUR')));
    }
}
