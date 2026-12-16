<?php

namespace Api\Tests\Presentation\Common;

use Api\Presentation\Common\Page;
use Doctrine\Common\Collections\ArrayCollection;
use OpenSolid\Core\Domain\Repository\SelectablePaginator;
use PHPUnit\Framework\TestCase;

final class PageTest extends TestCase
{
    public function testGivesTheItemsOfThePageAsResponsesAndTheTotalOfTheCollection(): void
    {
        $items = new ArrayCollection([new \ArrayObject(['a']), new \ArrayObject(['b']), $last = new \ArrayObject(['c'])]);

        $page = new Page(
            new SelectablePaginator($items, 2, 2),
            static fn (object $item): \stdClass => (object) ['item' => $item],
        );

        self::assertEquals([(object) ['item' => $last]], iterator_to_array($page, false));
        self::assertSame(3, $page->getTotalItems());
    }

    public function testAPageWithNoItemIsEmpty(): void
    {
        $page = new Page(
            new SelectablePaginator(new ArrayCollection(), 1, 10),
            static fn (object $item): object => $item,
        );

        self::assertSame([], iterator_to_array($page, false));
        self::assertSame(0, $page->getTotalItems());
    }
}
