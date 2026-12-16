<?php

namespace App\Tests\Store\Product\Infrastructure\Projection;

use App\Shared\Core\Domain\Error\InvalidCurrencyCode;
use App\Shared\Core\Domain\Model\CurrencyCode;
use App\Store\Product\Application\ProductMetrics\Decrease\DecreaseProductMetrics;
use App\Store\Product\Application\ProductMetrics\Increase\IncreaseProductMetrics;
use App\Store\Product\Domain\Event\ProductCreated;
use App\Store\Product\Domain\Event\ProductDeleted;
use App\Store\Product\Domain\Event\ProductPriceChanged;
use App\Store\Product\Infrastructure\Projection\ProductMetricsProjector;
use OpenSolid\Core\Application\Command\Bus\CommandBus;
use OpenSolid\Core\Application\Command\Message\Command;
use PHPUnit\Framework\TestCase;

/**
 * The projector gives each change to the command bus. The tests of the handlers check the numbers.
 */
final class ProductMetricsProjectorTest extends TestCase
{
    /** @var list<Command<mixed>> the commands that the projector executed */
    private array $commands = [];
    private ProductMetricsProjector $projector;

    protected function setUp(): void
    {
        $commandBus = self::createStub(CommandBus::class);
        $commandBus->method('execute')->willReturnCallback(function (Command $command): null {
            $this->commands[] = $command;

            return null;
        });

        $this->projector = new ProductMetricsProjector($commandBus);
    }

    public function testANewProductIncreasesTheMetricsOfItsCurrency(): void
    {
        ($this->projector)(new ProductCreated('id-1', 'Keyboard', 4999, 'USD'));

        self::assertEquals([new IncreaseProductMetrics(new CurrencyCode('USD'))], $this->commands);
    }

    public function testADeletedProductDecreasesTheMetricsOfItsCurrency(): void
    {
        ($this->projector)(new ProductDeleted('id-1', 4999, 'USD'));

        self::assertEquals([new DecreaseProductMetrics(new CurrencyCode('USD'))], $this->commands);
    }

    public function testAPriceInAnotherCurrencyMovesTheProductToThatCurrency(): void
    {
        ($this->projector)(new ProductPriceChanged('id-1', 3999, 'EUR', 4999, 'USD'));

        self::assertEquals([
            new DecreaseProductMetrics(new CurrencyCode('USD')),
            new IncreaseProductMetrics(new CurrencyCode('EUR')),
        ], $this->commands);
    }

    public function testANewAmountInTheSameCurrencyChangesNothing(): void
    {
        ($this->projector)(new ProductPriceChanged('id-1', 5999, 'USD', 4999, 'USD'));

        self::assertSame([], $this->commands);
    }

    public function testAnEventWithACurrencyThatIsNotValidChangesNothing(): void
    {
        try {
            ($this->projector)(new ProductCreated('id-1', 'Keyboard', 4999, 'usd'));
            self::fail('The projector accepted a currency that is not valid.');
        } catch (InvalidCurrencyCode $error) {
            self::assertEquals(InvalidCurrencyCode::notIso4217('usd'), $error);
        }

        self::assertSame([], $this->commands);
    }

    public function testAPriceChangeWithAPreviousCurrencyThatIsNotValidChangesNothing(): void
    {
        try {
            ($this->projector)(new ProductPriceChanged('id-1', 3999, 'EUR', 4999, 'usd'));
            self::fail('The projector accepted a currency that is not valid.');
        } catch (InvalidCurrencyCode $error) {
            self::assertEquals(InvalidCurrencyCode::notIso4217('usd'), $error);
        }

        self::assertSame([], $this->commands);
    }
}
