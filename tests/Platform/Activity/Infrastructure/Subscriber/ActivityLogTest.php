<?php

namespace App\Tests\Platform\Activity\Infrastructure\Subscriber;

use Admin\Tests\AdminKernelTestCase;
use App\Platform\Activity\Application\Activity\SuggestEvents\SuggestActivityEvents;
use App\Platform\Activity\Application\Activity\Search\SearchActivities;
use App\Platform\Activity\Domain\Model\Activity;
use App\Shared\Core\Domain\Model\CurrencyCode;
use App\Store\Product\Application\Product\Create\CreateProduct;
use App\Store\Product\Application\Product\Delete\DeleteProduct;
use App\Store\Product\Application\Product\Update\UpdateProduct;
use App\Store\Product\Domain\Model\ProductId;
use App\Store\Product\Domain\Model\ProductName;
use App\Store\Product\Domain\Model\ProductPrice;
use OpenSolid\Core\Application\Command\Bus\CommandBus;
use OpenSolid\Core\Application\Query\Bus\QueryBus;

/**
 * The domain events of the application fill the activity log, through the buses and the
 * database. The recorder subscribes to the base class of the events, and the commands of the
 * products are the examples of the test: the log gets their events with no subscriber for them.
 *
 * The tests run without the Messenger worker: the recorder of the activities runs before the
 * command returns.
 */
final class ActivityLogTest extends AdminKernelTestCase
{
    private CommandBus $commandBus;
    private QueryBus $queryBus;

    protected function setUp(): void
    {
        self::createSchema();
        $commandBus = self::getContainer()->get(CommandBus::class);
        self::assertInstanceOf(CommandBus::class, $commandBus);
        $this->commandBus = $commandBus;
        $queryBus = self::getContainer()->get(QueryBus::class);
        self::assertInstanceOf(QueryBus::class, $queryBus);
        $this->queryBus = $queryBus;
    }

    public function testRecordsEachDomainEventWithItsPayload(): void
    {
        $before = new \DateTimeImmutable('-1 second');
        $id = $this->createProduct();
        $this->commandBus->execute(new UpdateProduct($id, new ProductName('Mouse'), new ProductPrice(4999, new CurrencyCode('USD'))));
        $this->commandBus->execute(new UpdateProduct($id, new ProductName('Mouse'), new ProductPrice(3999, new CurrencyCode('EUR'))));
        $this->commandBus->execute(new DeleteProduct($id));
        $after = new \DateTimeImmutable('+1 second');

        $activities = $this->activities();

        // The newest activity is first. The events can be in the same second: their ids then give the order.
        self::assertSame(['ProductDeleted', 'ProductPriceChanged', 'ProductRenamed', 'ProductCreated'], self::events($activities));
        self::assertEquals(['aggregateId' => $id->value, 'amount' => 3999, 'currency' => 'EUR'], self::values($activities[0]));
        self::assertEquals(['aggregateId' => $id->value, 'amount' => 3999, 'currency' => 'EUR', 'previousAmount' => 4999, 'previousCurrency' => 'USD'], self::values($activities[1]));
        self::assertEquals(['aggregateId' => $id->value, 'name' => 'Mouse'], self::values($activities[2]));
        self::assertEquals(['aggregateId' => $id->value, 'name' => 'Keyboard', 'amount' => 4999, 'currency' => 'USD'], self::values($activities[3]));

        foreach ($activities as $activity) {
            self::assertGreaterThanOrEqual($before, $activity->occurredAt);
            self::assertLessThanOrEqual($after, $activity->occurredAt);
            // The payload has all the data of the event, with its id and its time.
            $data = self::data($activity);
            self::assertSame($activity->id, $data['id']);
            $occurredOn = $data['occurredOn'];
            self::assertIsString($occurredOn);
            self::assertSame($activity->occurredAt->format('Y-m-d H:i:s'), new \DateTimeImmutable($occurredOn)->format('Y-m-d H:i:s'));
        }
    }

    public function testOneCommandThatRecordsTwoEventsGivesTwoActivities(): void
    {
        $id = $this->createProduct();

        $this->commandBus->execute(new UpdateProduct($id, new ProductName('Mouse'), new ProductPrice(3999, new CurrencyCode('EUR'))));

        $events = self::events($this->activities());
        sort($events);
        self::assertSame(['ProductCreated', 'ProductPriceChanged', 'ProductRenamed'], $events);
    }

    public function testACommandThatRecordsNoEventGivesNoActivity(): void
    {
        $id = $this->createProduct();

        $this->commandBus->execute(new UpdateProduct($id, new ProductName('Keyboard'), new ProductPrice(4999, new CurrencyCode('USD'))));

        self::assertSame(['ProductCreated'], self::events($this->activities()));
    }

    public function testGivesTheActivitiesOfOneEvent(): void
    {
        $first = $this->createProduct();
        $second = $this->createProduct();
        $this->commandBus->execute(new DeleteProduct($second));

        $created = iterator_to_array($this->queryBus->ask(new SearchActivities(event: 'ProductCreated')), false);
        $deleted = iterator_to_array($this->queryBus->ask(new SearchActivities(event: 'ProductDeleted')), false);

        self::assertSame([$second->value, $first->value], array_column(array_map(self::data(...), $created), 'aggregateId'));
        self::assertCount(1, $deleted);
        self::assertSame($second->value, self::data($deleted[0])['aggregateId']);
        self::assertSame(3, $this->queryBus->ask(new SearchActivities())->getTotalItems());
    }

    public function testGivesTheEventsOfTheLog(): void
    {
        self::assertSame([], $this->queryBus->ask(new SuggestActivityEvents('Product')));

        $id = $this->createProduct();
        $this->createProduct();
        $this->commandBus->execute(new DeleteProduct($id));

        self::assertSame(['ProductCreated', 'ProductDeleted'], $this->queryBus->ask(new SuggestActivityEvents('Product')));
        self::assertSame(['ProductDeleted'], $this->queryBus->ask(new SuggestActivityEvents('deleted')));
    }

    private function createProduct(): ProductId
    {
        return $this->commandBus->execute(new CreateProduct(new ProductName('Keyboard'), new ProductPrice(4999, new CurrencyCode('USD'))))->id;
    }

    /**
     * @return list<Activity>
     */
    private function activities(): array
    {
        return iterator_to_array($this->queryBus->ask(new SearchActivities()), false);
    }

    /**
     * The data of the payload of an activity, which is a JSON text.
     *
     * @return array<mixed>
     */
    private static function data(Activity $activity): array
    {
        $data = json_decode($activity->payload, true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }

    /**
     * The data of an activity without the id and the time of its event, which each test run changes.
     *
     * @return array<mixed>
     */
    private static function values(Activity $activity): array
    {
        return array_diff_key(self::data($activity), ['id' => true, 'occurredOn' => true]);
    }

    /**
     * @param list<Activity> $activities
     *
     * @return list<string>
     */
    private static function events(array $activities): array
    {
        return array_map(static fn (Activity $activity): string => $activity->event, $activities);
    }
}
