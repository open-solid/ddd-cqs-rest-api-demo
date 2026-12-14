<?php

namespace App\Tests\Shared\Core\Domain\Model;

use App\Shared\Core\Domain\Error\InvalidIdentifier;
use App\Shared\Core\Domain\Model\Identifier;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

final class IdentifierTest extends TestCase
{
    private const string UUID = '0197a5d6-3c5e-7b3a-9c41-2f6d8e4b1a70';

    public function testHoldsAValidUuid(): void
    {
        $id = new TestIdentifier(self::UUID);

        self::assertSame(self::UUID, $id->value);
        self::assertSame(self::UUID, (string) $id);
    }

    public function testGeneratesAUuidOfItsOwnClass(): void
    {
        $id = TestIdentifier::generate();

        self::assertInstanceOf(TestIdentifier::class, $id);
        self::assertTrue(Uuid::isValid($id->value));
    }

    public function testGeneratesADifferentValueEachTime(): void
    {
        self::assertNotSame(TestIdentifier::generate()->value, TestIdentifier::generate()->value);
    }

    #[DataProvider('invalidValues')]
    public function testRejectsAValueThatIsNotAUuid(string $value): void
    {
        $this->expectExceptionObject(InvalidIdentifier::notUuid($value));

        new TestIdentifier($value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidValues(): iterable
    {
        yield 'empty' => [''];
        yield 'plain text' => ['not-a-uuid'];
        yield 'too short' => ['0197a5d6-3c5e-7b3a-9c41'];
        yield 'too long' => [self::UUID.'0'];
        yield 'invalid character' => ['0197a5d6-3c5e-7b3a-9c41-2f6d8e4b1a7z'];
        yield 'leading space' => [' '.self::UUID];
        yield 'trailing newline' => [self::UUID."\n"];
    }
}

final readonly class TestIdentifier extends Identifier
{
}
