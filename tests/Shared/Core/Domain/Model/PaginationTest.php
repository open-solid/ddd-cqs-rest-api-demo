<?php

namespace App\Tests\Shared\Core\Domain\Model;

use App\Shared\Core\Domain\Error\InvalidPagination;
use App\Shared\Core\Domain\Model\Pagination;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PaginationTest extends TestCase
{
    public function testHoldsThePageAndTheSize(): void
    {
        $pagination = new Pagination(3, 25);

        self::assertSame(3, $pagination->page);
        self::assertSame(25, $pagination->size);
    }

    public function testIsTheFirstPageOfTheDefaultSizeByDefault(): void
    {
        $pagination = new Pagination();

        self::assertSame(1, $pagination->page);
        self::assertSame(Pagination::DEFAULT_SIZE, $pagination->size);
    }

    #[DataProvider('tooLowPages')]
    public function testRejectsAPageLowerThanOne(int $page): void
    {
        $this->expectExceptionObject(InvalidPagination::pageTooLow());

        new Pagination($page);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function tooLowPages(): iterable
    {
        yield 'zero' => [0];
        yield 'negative' => [-1];
    }

    public function testAcceptsTheLimitsOfTheSize(): void
    {
        self::assertSame(1, new Pagination(size: 1)->size);
        self::assertSame(100, new Pagination(size: 100)->size);
    }

    #[DataProvider('sizesOutOfRange')]
    public function testRejectsASizeOutOfRange(int $size): void
    {
        $this->expectExceptionObject(InvalidPagination::sizeOutOfRange(100));

        new Pagination(1, $size);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function sizesOutOfRange(): iterable
    {
        yield 'zero' => [0];
        yield 'negative' => [-10];
        yield 'one too many' => [101];
    }

    public function testEqualsAPaginationWithTheSameValues(): void
    {
        self::assertTrue(new Pagination(2, 10)->equals(new Pagination(2, 10)));
    }

    public function testDoesNotEqualAPaginationWithDifferentValues(): void
    {
        self::assertFalse(new Pagination(2, 10)->equals(new Pagination(3, 10)));
        self::assertFalse(new Pagination(2, 10)->equals(new Pagination(2, 20)));
    }
}
