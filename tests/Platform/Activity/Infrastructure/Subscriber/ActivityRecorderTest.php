<?php

namespace App\Tests\Platform\Activity\Infrastructure\Subscriber;

use App\Platform\Activity\Application\Activity\Record\RecordActivity;
use App\Platform\Activity\Infrastructure\Subscriber\ActivityRecorder;
use App\Store\Product\Domain\Event\ProductCreated;
use App\Store\Product\Domain\Event\ProductDeleted;
use App\Store\Product\Domain\Event\ProductPriceChanged;
use App\Store\Product\Domain\Event\ProductRenamed;
use OpenSolid\Core\Application\Command\Bus\CommandBus;
use OpenSolid\Core\Application\Command\Message\Command;
use OpenSolid\Core\Domain\Event\Message\DomainEvent;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The recorder gives each activity to the command bus. The test of the handler checks the log.
 *
 * The recorder knows only the base class of the domain events. The events of the products are
 * the examples of the test.
 */
final class ActivityRecorderTest extends TestCase
{
    private const string PRODUCT_ID = '0197a5d6-3c5e-7b3a-9c41-2f6d8e4b1a70';

    /** @var list<Command<mixed>> the commands that the recorder executed */
    private array $commands = [];
    private ActivityRecorder $recorder;

    protected function setUp(): void
    {
        $commandBus = self::createStub(CommandBus::class);
        $commandBus->method('execute')->willReturnCallback(function (Command $command): null {
            $this->commands[] = $command;

            return null;
        });

        $this->recorder = new ActivityRecorder($commandBus);
    }

    /**
     * The event of the activity is the name of the event class. The payload is a JSON text of all
     * the data of the event: its id, its aggregate id, its time as a text, then its own values.
     * The text has the format that a page shows.
     *
     * @param array<string, mixed> $values the values of the event class
     */
    #[DataProvider('events')]
    public function testRecordsTheActivityOfADomainEvent(DomainEvent $event, string $name, array $values): void
    {
        ($this->recorder)($event);

        self::assertCount(1, $this->commands);
        $command = $this->commands[0];
        self::assertInstanceOf(RecordActivity::class, $command);
        self::assertSame($event->id, $command->id);
        self::assertSame($name, $command->event);
        self::assertSame(
            ['id' => $event->id, 'aggregateId' => self::PRODUCT_ID, 'occurredOn' => $event->occurredOn->format(\DateTimeInterface::RFC3339_EXTENDED)] + $values,
            self::data($command),
        );
        self::assertSame($event->occurredOn, $command->occurredAt);
    }

    /**
     * @return iterable<string, array{DomainEvent, string, array<string, mixed>}>
     */
    public static function events(): iterable
    {
        yield 'a new product' => [
            new ProductCreated(self::PRODUCT_ID, 'Keyboard', 4999, 'USD'),
            'ProductCreated',
            ['name' => 'Keyboard', 'amount' => 4999, 'currency' => 'USD'],
        ];
        yield 'a new name' => [
            new ProductRenamed(self::PRODUCT_ID, 'Mouse'),
            'ProductRenamed',
            ['name' => 'Mouse'],
        ];
        yield 'a new price' => [
            new ProductPriceChanged(self::PRODUCT_ID, 3999, 'EUR', 4999, 'USD'),
            'ProductPriceChanged',
            ['amount' => 3999, 'currency' => 'EUR', 'previousAmount' => 4999, 'previousCurrency' => 'USD'],
        ];
        yield 'a deleted product' => [
            new ProductDeleted(self::PRODUCT_ID, 4999, 'USD'),
            'ProductDeleted',
            ['amount' => 4999, 'currency' => 'USD'],
        ];
    }

    public function testTheTimeOfTheEventIsATextInThePayload(): void
    {
        $event = new ProductRenamed(self::PRODUCT_ID, 'Mouse');

        ($this->recorder)($event);

        self::assertInstanceOf(RecordActivity::class, $this->commands[0]);
        $occurredOn = self::data($this->commands[0])['occurredOn'];
        self::assertIsString($occurredOn);
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{3}[+-]\d{2}:\d{2}$/', $occurredOn);
        self::assertEquals(
            $event->occurredOn->format('Y-m-d H:i:s.v P'),
            new \DateTimeImmutable($occurredOn)->format('Y-m-d H:i:s.v P'),
        );
    }

    public function testThePayloadIsAJsonTextWithAValueOnEachLineAndTheLettersAndTheSlashesAsTheyAre(): void
    {
        $event = new ProductRenamed(self::PRODUCT_ID, 'Ratón ñ 1/2');

        ($this->recorder)($event);

        self::assertInstanceOf(RecordActivity::class, $this->commands[0]);
        self::assertSame(
            sprintf(
                "{\n    \"id\": \"%s\",\n    \"aggregateId\": \"%s\",\n    \"occurredOn\": \"%s\",\n    \"name\": \"Ratón ñ 1/2\"\n}",
                $event->id,
                self::PRODUCT_ID,
                $event->occurredOn->format(\DateTimeInterface::RFC3339_EXTENDED),
            ),
            $this->commands[0]->payload,
        );
    }

    public function testTwoEventsGiveTwoActivities(): void
    {
        ($this->recorder)(new ProductRenamed(self::PRODUCT_ID, 'Mouse'));
        ($this->recorder)(new ProductRenamed(self::PRODUCT_ID, 'Keyboard'));

        self::assertCount(2, $this->commands);
        self::assertInstanceOf(RecordActivity::class, $this->commands[0]);
        self::assertInstanceOf(RecordActivity::class, $this->commands[1]);
        self::assertNotSame($this->commands[0]->id, $this->commands[1]->id);
    }

    /**
     * The data of the payload of a command, which is a JSON text.
     *
     * @return array<mixed>
     */
    private static function data(RecordActivity $command): array
    {
        $data = json_decode($command->payload, true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }
}
