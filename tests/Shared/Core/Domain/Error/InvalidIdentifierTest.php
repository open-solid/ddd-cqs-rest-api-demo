<?php

namespace App\Tests\Shared\Core\Domain\Error;

use App\Shared\Core\Domain\Error\InvalidIdentifier;
use OpenSolid\Core\Domain\Error\InvariantViolation;
use PHPUnit\Framework\TestCase;

final class InvalidIdentifierTest extends TestCase
{
    public function testNotUuid(): void
    {
        $error = InvalidIdentifier::notUuid('abc');

        self::assertInstanceOf(InvariantViolation::class, $error);
        self::assertSame('The identifier "abc" is not a valid UUID.', $error->getMessage());
    }
}
