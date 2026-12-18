<?php

namespace Admin\Tests\Activity\Presentation\Ui;

use Admin\Tests\AdminKernelTestCase;
use App\Platform\Activity\Domain\Model\Activity;
use App\Tests\Platform\Activity\Domain\Model\ActivityMother;
use Doctrine\ORM\EntityManagerInterface;
use Phem\Attribute\Header;
use Phem\Test\InteractsWithPhem;

/**
 * Run "make phem" first: the test uses the compiled .phem files.
 */
final class ActivityDetailPageTest extends AdminKernelTestCase
{
    use InteractsWithPhem;

    private const string PRODUCT_ID = '0197a5d6-3c5e-7b3a-9c41-2f6d8e4b1a70';

    private string $id;

    protected function setUp(): void
    {
        $em = self::createSchema();
        $activity = ActivityMother::record(
            event: 'ProductPriceChanged',
            payload: sprintf('{"aggregateId":"%s","name":"Ratón ñ","amount":3999,"url":"https://example.com/a"}', self::PRODUCT_ID),
            occurredAt: '2026-01-15 10:20:30',
        );
        $em->persist($activity);
        $em->persist(ActivityMother::record(event: 'ProductDeleted', payload: sprintf('{"aggregateId":"%s"}', self::PRODUCT_ID)));
        $em->flush();
        $em->clear();

        $this->id = $activity->id;
    }

    public function testShowsTheTimeTheEventAndThePayloadOfTheActivity(): void
    {
        $page = $this->visit('/activity/'.$this->id)
            ->assertSelectorTextContains('h1', 'Activity')
            ->assertSelectorExists('nav a[aria-current="page"][href="/activity"]')
            ->assertSelectorTextContains('main a[href="/activity"]', 'Back to the activity log')
            ->assertSelectorCount(3, 'dl dt')
            ->assertSelectorTextContains('dl div:nth-of-type(1) dt', 'Occurred On')
            ->assertSelectorTextContains('dl div:nth-of-type(1) dd', '2026-01-15 10:20:30')
            ->assertSelectorTextContains('dl div:nth-of-type(2) dt', 'Event')
            ->assertSelectorTextContains('dl div:nth-of-type(2) dd', 'ProductPriceChanged')
            ->assertSelectorTextContains('dl div:nth-of-type(3) dt', 'Payload')
            ->assertDontSee('ProductDeleted');

        $payload = $page->document()->querySelector('dl div:nth-of-type(3) dd pre');
        self::assertNotNull($payload);
        // The page shows the JSON text with a value on each line, and with the letters and the slashes of a text as they are.
        self::assertSame(
            "{\n    \"aggregateId\": \"".self::PRODUCT_ID."\",\n    \"name\": \"Ratón ñ\",\n    \"amount\": 3999,\n    \"url\": \"https://example.com/a\"\n}",
            $payload->textContent,
        );
    }

    public function testShowsOnlyTheTitleAndTheDetailsInAModal(): void
    {
        $this->visit('/activity/'.$this->id, ['HTTP_'.strtoupper(str_replace('-', '_', Header::MODAL)) => '1'])
            ->assertSelectorTextContains('h1', 'Activity')
            ->assertSelectorTextContains('dl div:nth-of-type(1) dd', '2026-01-15 10:20:30')
            ->assertSelectorTextContains('dl div:nth-of-type(2) dd', 'ProductPriceChanged')
            ->assertSelectorExists('dl div:nth-of-type(3) dd pre')
            ->assertSelectorNotExists('aside')
            ->assertDontSee('Back to the activity log');
    }

    public function testShowsAnEmptyPayload(): void
    {
        $activity = $this->persist(ActivityMother::record(event: 'CacheCleared'));

        $this->visit('/activity/'.$activity->id)
            ->assertSelectorTextContains('dl div:nth-of-type(2) dd', 'CacheCleared')
            ->assertSelectorTextContains('dl div:nth-of-type(3) dd pre', '{}');
    }

    public function testShowsThePayloadOfTheOldJsonColumn(): void
    {
        // The JSON type of Doctrine gave the code of a letter and of a slash to the text.
        $activity = $this->persist(ActivityMother::record(payload: '{"name":"Rat\u00f3n","url":"https:\/\/example.com\/a"}'));

        $payload = $this->visit('/activity/'.$activity->id)->document()->querySelector('dl div:nth-of-type(3) dd pre');
        self::assertNotNull($payload);
        self::assertSame("{\n    \"name\": \"Ratón\",\n    \"url\": \"https://example.com/a\"\n}", $payload->textContent);
    }

    public function testShowsAPayloadThatIsNotJsonAsItIs(): void
    {
        $activity = $this->persist(ActivityMother::record(payload: 'not JSON'));

        $this->visit('/activity/'.$activity->id)
            ->assertSelectorTextContains('dl div:nth-of-type(3) dd pre', 'not JSON');
    }

    public function testAnActivityThatTheLogDoesNotHaveIsNotFound(): void
    {
        $this->visit('/activity/'.ActivityMother::id())->assertStatus(404);
    }

    public function testAnIdThatIsNotAUuidIsNotFound(): void
    {
        $this->visit('/activity/renamed')->assertStatus(404);
    }

    /**
     * Adds one more activity to the log.
     */
    private function persist(Activity $activity): Activity
    {
        $em = self::getContainer()->get('doctrine.orm.entity_manager');
        self::assertInstanceOf(EntityManagerInterface::class, $em);
        $em->persist($activity);
        $em->flush();

        return $activity;
    }
}
