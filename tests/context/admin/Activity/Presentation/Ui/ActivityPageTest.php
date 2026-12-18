<?php

namespace Admin\Tests\Activity\Presentation\Ui;

use Admin\Tests\AdminKernelTestCase;
use App\Platform\Activity\Application\Activity\SuggestEvents\SuggestActivityEvents;
use App\Platform\Activity\Domain\Model\Activity;
use App\Tests\Platform\Activity\Domain\Model\ActivityMother;
use Doctrine\ORM\EntityManagerInterface;
use Phem\Test\InteractsWithPhem;

/**
 * Renders the page through the kernel, with the activities of the test database. Run
 * "make phem" first: the test uses the compiled .phem files.
 *
 * The log has 50 activities of one product: its creation, which is the oldest, then 46 changes
 * of its price, then 3 changes of its name, which are the newest.
 */
final class ActivityPageTest extends AdminKernelTestCase
{
    use InteractsWithPhem;

    private const string PRODUCT_ID = '0197a5d6-3c5e-7b3a-9c41-2f6d8e4b1a70';
    private const string ROWS = 'section[aria-label="Activities"] tbody tr';
    private const string HEADS = 'section[aria-label="Activities"] thead th';
    private const string MORE = 'section[aria-label="Activities"] [data-more]';
    private const string DETAILS = 'a[href^="/activity/"][data-phem-modal]';
    private const string FILTER = '#event-input';
    private const string SUGGESTIONS = '[data-slot="combobox-item"]';

    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->em = self::createSchema();
        $time = new \DateTimeImmutable('2026-01-15 10:00:00');

        $this->em->persist(ActivityMother::record(
            event: 'ProductCreated',
            payload: sprintf('{"aggregateId":"%s","name":"Keyboard","amount":1000,"currency":"USD"}', self::PRODUCT_ID),
            occurredAt: $time->format('Y-m-d H:i:s'),
        ));

        foreach (range(1, 46) as $number) {
            $this->em->persist(ActivityMother::record(
                event: 'ProductPriceChanged',
                payload: sprintf('{"aggregateId":"%s","amount":%d,"currency":"USD","previousAmount":%d,"previousCurrency":"USD"}', self::PRODUCT_ID, 1000 + $number, 999 + $number),
                occurredAt: $time->modify(sprintf('+%d hours', $number))->format('Y-m-d H:i:s'),
            ));
        }

        foreach (['Mouse', 'Mouse Pad', 'Ratón ñ'] as $number => $name) {
            $this->em->persist(ActivityMother::record(
                event: 'ProductRenamed',
                payload: sprintf('{"aggregateId":"%s","name":"%s"}', self::PRODUCT_ID, $name),
                occurredAt: sprintf('2026-02-01 10:0%d:00', $number),
            ));
        }

        $this->em->flush();
        $this->em->clear();
    }

    public function testShowsTheNewestActivitiesWithTheMenu(): void
    {
        $this->visit('/activity')
            ->assertSelectorTextContains('h1', 'Activity')
            ->assertSelectorExists('nav a[aria-current="page"][href="/activity"]')
            ->assertSelectorExists('nav a[href="/products"]:not([aria-current])')
            ->assertSelectorCount(20, self::ROWS)
            ->assertSelectorTextContains(self::ROWS.':nth-child(1)', '2026-02-01 10:02:00')
            ->assertSelectorTextContains(self::ROWS.':nth-child(1)', 'ProductRenamed')
            ->assertSelectorTextContains(self::ROWS.':nth-child(3)', 'ProductRenamed')
            ->assertSelectorTextContains(self::ROWS.':nth-child(4)', 'ProductPriceChanged')
            ->assertSelectorExists(self::MORE)
            ->assertSelectorTextContains('section[aria-label="Activities"] [role="status"]', '50 activities');
    }

    public function testTheHeadOfAColumnSortsTheLog(): void
    {
        $page = $this->visit('/activity')
            ->assertSelectorCount(2, self::HEADS.' button')
            ->assertSelectorTextContains(self::HEADS.'[aria-sort="descending"]', 'Time');

        // The first click on the head of another column sorts its values up.
        $page->click(self::HEADS.':nth-child(2) button')
            ->assertQuery('sort', 'event')
            ->assertSelectorTextContains(self::HEADS.'[aria-sort="ascending"]', 'Event')
            ->assertSelectorCount(20, self::ROWS)
            ->assertSelectorTextContains(self::ROWS.':nth-child(1)', 'ProductCreated')
            // The activities of one event have the newest activity first.
            ->assertSelectorTextContains(self::ROWS.':nth-child(2)', '2026-01-17 08:00:00')
            ->assertSee('50 activities');

        // The next click sorts them down.
        $page->click(self::HEADS.':nth-child(2) button')
            ->assertQuery('sort', '-event')
            ->assertSelectorTextContains(self::HEADS.'[aria-sort="descending"]', 'Event')
            ->assertSelectorCount(20, self::ROWS)
            ->assertSelectorTextContains(self::ROWS.':nth-child(1)', '2026-02-01 10:02:00')
            ->assertSelectorTextContains(self::ROWS.':nth-child(4)', 'ProductPriceChanged');
    }

    public function testSortsTheLogFromTheUrlWithTheOldestActivityFirst(): void
    {
        $this->visit('/activity?sort=time')
            ->assertSelectorTextContains(self::HEADS.'[aria-sort="ascending"]', 'Time')
            ->assertSelectorTextContains(self::ROWS.':nth-child(1)', '2026-01-15 10:00:00')
            ->assertSelectorTextContains(self::ROWS.':nth-child(1)', 'ProductCreated')
            ->assertSelectorTextContains(self::ROWS.':nth-child(2)', '2026-01-15 11:00:00');
    }

    public function testLoadsTheNextActivitiesInTheOrderOfTheSort(): void
    {
        $this->visit('/activity?sort=time')
            ->visible(self::MORE)
            ->visible(self::MORE)
            ->assertSelectorCount(50, self::ROWS)
            ->assertSelectorTextContains(self::ROWS.':nth-child(21)', '2026-01-16 06:00:00')
            ->assertSelectorTextContains(self::ROWS.':last-child', '2026-02-01 10:02:00')
            ->assertSelectorNotExists(self::MORE);
    }

    public function testAChangeOfTheSortStartsANewFeed(): void
    {
        $this->visit('/activity')
            ->visible(self::MORE)
            ->assertSelectorCount(40, self::ROWS)
            ->click(self::HEADS.':nth-child(1) button')
            ->assertQuery('sort', 'time')
            ->assertSelectorCount(20, self::ROWS)
            ->assertSelectorTextContains(self::ROWS.':nth-child(1)', '2026-01-15 10:00:00');
    }

    public function testTheSortStaysWithTheFilter(): void
    {
        $this->visit('/activity?event=ProductRenamed&sort=time')
            ->assertSelectorCount(3, self::ROWS)
            ->assertSelectorTextContains(self::ROWS.':nth-child(1)', '2026-02-01 10:00:00')
            ->assertSelectorTextContains(self::ROWS.':nth-child(3)', '2026-02-01 10:02:00');
    }

    public function testIgnoresASortOfTheUrlThatIsNotValid(): void
    {
        $this->visit('/activity?sort=payload')
            ->assertSelectorTextContains(self::HEADS.'[aria-sort="descending"]', 'Time')
            ->assertSelectorCount(1, self::HEADS.'[aria-sort]')
            ->assertSelectorTextContains(self::ROWS.':nth-child(1)', '2026-02-01 10:02:00');
    }

    public function testTheListScrollsBelowTheHeadOfTheTable(): void
    {
        $this->visit('/activity')
            // The box of the list scrolls, and the end of the list is in the box.
            ->assertSelectorExists('section[aria-label="Activities"] [data-scroll].overflow-auto > table')
            ->assertSelectorExists('section[aria-label="Activities"] [data-scroll] > [data-more]')
            ->assertSelectorCount(3, 'section[aria-label="Activities"] thead th.sticky')
            // The page has the height of the window, as the menu has.
            ->assertSelectorExists('main[class*="100dvh"]')
            ->assertSelectorExists('aside.md\\:sticky');
    }

    public function testLoadsTheNextActivitiesWhenTheEndOfTheListComesIntoView(): void
    {
        $page = $this->visit('/activity')
            ->visible(self::MORE)
            ->assertSelectorCount(40, self::ROWS)
            ->assertSelectorExists(self::MORE);

        $page->visible(self::MORE)
            ->assertSelectorCount(50, self::ROWS)
            ->assertSelectorTextContains(self::ROWS.':last-child', '2026-01-15 10:00:00')
            ->assertSelectorTextContains(self::ROWS.':last-child', 'ProductCreated')
            ->assertSelectorNotExists(self::MORE)
            ->assertSee('50 activities');
    }

    public function testShowsEachActivityOneTimeWhenTheLogGrowsDuringTheScroll(): void
    {
        $page = $this->visit('/activity');
        // A new activity moves each activity of the log one position down.
        $this->em->persist(ActivityMother::record(event: 'ProductDeleted', occurredAt: '2026-03-01 10:00:00'));
        $this->em->flush();

        $page->visible(self::MORE)->visible(self::MORE);

        $ids = [];

        foreach ($page->document()->querySelectorAll(self::ROWS) as $row) {
            $ids[] = $row->getAttribute('id');
        }

        self::assertCount(50, $ids);
        self::assertCount(50, array_unique($ids));
        $page->assertSelectorTextContains(self::ROWS.':last-child', '2026-01-15 10:00:00')
            ->assertSelectorNotExists(self::MORE);
    }

    public function testEachActivityHasALinkThatOpensItsPageInAModal(): void
    {
        $page = $this->visit('/activity')
            ->assertSelectorCount(20, self::ROWS.' '.self::DETAILS)
            ->assertSelectorCount(20, self::ROWS.' '.self::DETAILS.'[aria-label="Show the activity"][title="Show the activity"]');

        $row = $page->document()->querySelector(self::ROWS.':nth-child(1)');
        self::assertNotNull($row);
        $link = $row->querySelector(self::DETAILS);
        self::assertNotNull($link);
        // The id of the row is the id of its activity.
        $id = substr((string) $link->getAttribute('href'), \strlen('/activity/'));
        self::assertSame(36, \strlen($id));
        self::assertStringContainsString($id, (string) $row->getAttribute('id'));

        $this->visit((string) $link->getAttribute('href'))
            ->assertSelectorTextContains('dl div:nth-of-type(1) dd', '2026-02-01 10:02:00')
            ->assertSelectorTextContains('dl div:nth-of-type(2) dd', 'ProductRenamed')
            ->assertSelectorTextContains('dl div:nth-of-type(3) dd', 'Ratón ñ');
    }

    public function testTheNextActivitiesHaveTheirLinkAlso(): void
    {
        $page = $this->visit('/activity')->visible(self::MORE)->visible(self::MORE)
            ->assertSelectorCount(50, self::ROWS.' '.self::DETAILS);

        $link = $page->document()->querySelector(self::ROWS.':last-child '.self::DETAILS);
        self::assertNotNull($link);

        $this->visit((string) $link->getAttribute('href'))
            ->assertSelectorTextContains('dl div:nth-of-type(1) dd', '2026-01-15 10:00:00')
            ->assertSelectorTextContains('dl div:nth-of-type(2) dd', 'ProductCreated')
            ->assertSelectorTextContains('dl div:nth-of-type(3) dd', 'Keyboard');
    }

    public function testFiltersByEventFromTheUrl(): void
    {
        $this->visit('/activity?event=ProductRenamed')
            ->assertSelectorExists(self::FILTER.'[value="ProductRenamed"]')
            ->assertSelectorCount(3, self::ROWS)
            ->assertSelectorTextContains(self::ROWS.':nth-child(3)', '2026-02-01 10:00:00')
            ->assertSelectorNotExists(self::MORE)
            ->assertSee('3 activities');
    }

    public function testLoadsTheNextActivitiesOfTheEventOnly(): void
    {
        $this->visit('/activity?event=ProductPriceChanged')
            ->assertSelectorCount(20, self::ROWS)
            ->visible(self::MORE)
            ->visible(self::MORE)
            ->assertSelectorCount(46, self::ROWS)
            ->assertSelectorTextContains(self::ROWS.':nth-child(1)', 'ProductPriceChanged')
            ->assertSelectorTextContains(self::ROWS.':last-child', 'ProductPriceChanged')
            ->assertSee('46 activities');
    }

    public function testShowsNoActivityForAnEventOfTheUrlThatTheLogDoesNotHave(): void
    {
        $this->visit('/activity?event=OrderPlaced')
            ->assertSelectorExists(self::FILTER.'[value="OrderPlaced"]')
            ->assertSelectorCount(0, self::ROWS)
            ->assertSee('No activity found')
            ->assertSee('The log has no activity of this event.');
    }

    public function testShowsAnEmptyLog(): void
    {
        $this->em->createQuery(sprintf('DELETE FROM %s a', Activity::class))->execute();

        $this->visit('/activity')
            ->assertSelectorCount(0, self::ROWS)
            ->assertSelectorCount(0, self::SUGGESTIONS)
            ->assertSee('No activity found')
            ->assertSee('The log records each domain event.')
            ->assertSelectorNotExists(self::MORE);
    }

    public function testSuggestsNoEventBeforeTheUserTypesAText(): void
    {
        $this->visit('/activity')->assertSelectorCount(0, self::SUGGESTIONS);
        // The event of the URL is in the input, and the page does not load the events for it.
        $this->visit('/activity?event=ProductRenamed')->assertSelectorCount(0, self::SUGGESTIONS);
    }

    public function testSuggestsTheEventsOfTheLogInTheOrderOfTheAlphabet(): void
    {
        $this->visit('/activity')
            ->change(self::FILTER, 'product')
            ->assertSelectorCount(3, self::SUGGESTIONS)
            ->assertSelectorTextContains(self::SUGGESTIONS.':nth-child(1)', 'ProductCreated')
            ->assertSelectorTextContains(self::SUGGESTIONS.':nth-child(2)', 'ProductPriceChanged')
            ->assertSelectorTextContains(self::SUGGESTIONS.':nth-child(3)', 'ProductRenamed');
    }

    public function testSuggestsNoMoreEventsThanTheLimitOfTheQuery(): void
    {
        foreach (range(1, SuggestActivityEvents::LIMIT + 2) as $number) {
            $this->em->persist(ActivityMother::record(event: sprintf('OrderStep%02dDone', $number)));
        }

        $this->em->flush();

        $this->visit('/activity')
            ->change(self::FILTER, 'order')
            ->assertSelectorCount(SuggestActivityEvents::LIMIT, self::SUGGESTIONS)
            ->assertSelectorTextContains(self::SUGGESTIONS.':nth-child(1)', 'OrderStep01Done');
    }

    public function testSuggestsTheEventsWithTheTextInTheirName(): void
    {
        $this->visit('/activity')
            ->change(self::FILTER, 'pri')
            ->assertSelectorCount(1, self::SUGGESTIONS)
            ->assertSelectorTextContains(self::SUGGESTIONS, 'ProductPriceChanged')
            // The text alone does not change the filter.
            ->assertQuery('event', null)
            ->assertSelectorCount(20, self::ROWS);
    }

    public function testSuggestsNoEventForATextThatNoNameHas(): void
    {
        $this->visit('/activity')
            ->change(self::FILTER, 'Order')
            ->assertSelectorCount(0, self::SUGGESTIONS)
            ->assertSelectorTextContains('[data-phem-combobox-status="empty"]', 'No events found.');
    }

    public function testASuggestionSetsTheFilterToItsEvent(): void
    {
        $this->visit('/activity')
            ->change(self::FILTER, 'ren')
            ->click(self::SUGGESTIONS)
            ->assertQuery('event', 'ProductRenamed')
            ->assertSelectorCount(3, self::ROWS)
            ->assertSee('3 activities');
    }

    public function testAnEmptyTextShowsTheActivitiesOfAllEventsAgain(): void
    {
        $this->visit('/activity?event=ProductRenamed')
            ->assertSelectorCount(3, self::ROWS)
            ->change(self::FILTER, '')
            ->assertQuery('event', null)
            ->assertSelectorCount(0, self::SUGGESTIONS)
            ->assertSelectorCount(20, self::ROWS)
            ->assertSee('50 activities');
    }
}
