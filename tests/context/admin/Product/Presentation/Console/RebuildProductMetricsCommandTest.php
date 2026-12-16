<?php

namespace Admin\Tests\Product\Presentation\Console;

use Admin\Tests\AdminKernelTestCase;
use App\Shared\Core\Domain\Model\CurrencyCode;
use App\Store\Product\Application\ProductMetrics\Find\FindProductMetrics;
use App\Store\Product\Domain\Model\ProductMetrics;
use App\Tests\Store\Product\Domain\Model\ProductMother;
use Doctrine\ORM\EntityManagerInterface;
use OpenSolid\Core\Application\Query\Bus\QueryBus;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

final class RebuildProductMetricsCommandTest extends AdminKernelTestCase
{
    private EntityManagerInterface $em;
    private CommandTester $command;

    protected function setUp(): void
    {
        $this->em = self::createSchema();
        self::assertNotNull(self::$kernel);
        $this->command = new CommandTester(new Application(self::$kernel)->find('app:product-metrics:rebuild'));
    }

    public function testCountsTheProductsAgain(): void
    {
        // These products have no events, so the metrics do not count them.
        $this->em->persist(ProductMother::create(name: 'Keyboard', currency: 'USD'));
        $this->em->persist(ProductMother::create(name: 'Mouse', currency: 'USD'));
        $this->em->persist(ProductMother::create(name: 'Screen', currency: 'EUR'));
        $this->em->flush();

        $this->command->execute([]);

        $this->command->assertCommandIsSuccessful();
        self::assertStringContainsString('The product metrics now count 3 products in 2 currencies.', $this->command->getDisplay());
        self::assertSame(['EUR' => 1, 'USD' => 2], $this->metrics());
    }

    public function testReplacesTheNumbersThatAreWrong(): void
    {
        $this->em->persist(new ProductMetrics(new CurrencyCode('GBP'), 4));
        $this->em->flush();

        $this->command->execute([]);

        $this->command->assertCommandIsSuccessful();
        self::assertStringContainsString('The product metrics now count 0 products in 0 currencies.', $this->command->getDisplay());
        self::assertSame([], $this->metrics());
    }

    /**
     * @return array<string, int> the number of products of each currency that has products
     */
    private function metrics(): array
    {
        $queryBus = self::getContainer()->get(QueryBus::class);
        self::assertInstanceOf(QueryBus::class, $queryBus);
        $products = [];

        foreach ($queryBus->ask(new FindProductMetrics()) as $metrics) {
            $products[$metrics->currency->value] = $metrics->products;
        }

        return $products;
    }
}
