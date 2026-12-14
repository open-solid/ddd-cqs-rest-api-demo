<?php

namespace App\Tests\Shared\Core\Domain\Model;

use App\Shared\Core\Domain\Model\StringObject;
use PHPUnit\Framework\TestCase;

final class StringObjectTest extends TestCase
{
    public function testHoldsTheValue(): void
    {
        $object = new readonly class('some text') extends StringObject {};

        self::assertSame('some text', $object->value);
        self::assertSame('some text', (string) $object);
    }
}
