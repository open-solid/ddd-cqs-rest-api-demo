<?php

namespace App\Tests\Store\Product\Infrastructure\Persistence\Doctrine;

use Admin\Tests\AdminKernelTestCase;
use App\Shared\Core\Domain\Model\CurrencyCode;
use App\Store\Product\Domain\Model\ProductMetrics;
use App\Store\Product\Infrastructure\Persistence\Doctrine\DoctrineProductMetricsRepository;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The schema tool creates the table of the metrics from the XML mapping.
 */
final class DoctrineProductMetricsRepositoryTest extends AdminKernelTestCase
{
    private EntityManagerInterface $em;
    private DoctrineProductMetricsRepository $metrics;

    protected function setUp(): void
    {
        $this->em = self::createSchema();
        $this->metrics = new DoctrineProductMetricsRepository($this->em);
        // The lock of ofCurrency() needs a transaction: the command bus gives it to a handler.
        $this->em->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->em->rollback();

        parent::tearDown();
    }

    public function testStoresTheMetricsOfACurrency(): void
    {
        $this->metrics->add(new ProductMetrics(new CurrencyCode('USD'), 3));
        $this->em->flush();
        $this->em->clear();

        $metrics = $this->metrics->ofCurrency(new CurrencyCode('USD'));

        self::assertNotNull($metrics);
        self::assertEquals(new CurrencyCode('USD'), $metrics->currency);
        self::assertSame(3, $metrics->products);
    }

    public function testStoresAChangeOfTheMetrics(): void
    {
        $this->metrics->add(new ProductMetrics(new CurrencyCode('USD'), 3));
        $this->em->flush();

        $this->metrics->ofCurrency(new CurrencyCode('USD'))?->decrease();
        $this->em->flush();
        $this->em->clear();

        self::assertSame(2, $this->metrics->ofCurrency(new CurrencyCode('USD'))?->products);
    }

    public function testStoresANegativeNumber(): void
    {
        $this->metrics->add(new ProductMetrics(new CurrencyCode('USD'), -1));
        $this->em->flush();
        $this->em->clear();

        self::assertSame(-1, $this->metrics->ofCurrency(new CurrencyCode('USD'))?->products);
    }

    public function testHasNoMetricsForACurrencyWithoutARow(): void
    {
        $this->metrics->add(new ProductMetrics(new CurrencyCode('USD'), 3));
        $this->em->flush();

        self::assertNull($this->metrics->ofCurrency(new CurrencyCode('EUR')));
    }

    public function testOfCurrencyReadsTheNumberOfTheDatabaseAgain(): void
    {
        $metrics = new ProductMetrics(new CurrencyCode('USD'), 3);
        $this->metrics->add($metrics);
        $this->em->flush();
        // Another worker changed the row after this entity manager loaded it.
        $this->em->getConnection()->executeStatement("UPDATE product_metrics SET products = 5 WHERE currency = 'USD'");

        self::assertSame($metrics, $this->metrics->ofCurrency(new CurrencyCode('USD')));
        self::assertSame(5, $metrics->products);
    }

    public function testSearchesTheMetricsWithCriteria(): void
    {
        $this->metrics->add(new ProductMetrics(new CurrencyCode('USD'), 3));
        $this->metrics->add(new ProductMetrics(new CurrencyCode('GBP'), 0));
        $this->metrics->add(new ProductMetrics(new CurrencyCode('EUR'), 1));
        $this->em->flush();

        $all = $this->metrics->search(Criteria::create());
        $inUse = $this->metrics->search(
            Criteria::create()->where(Criteria::expr()->gt('products', 0))->orderBy(['currency' => \SortDirection::Ascending]),
        );

        self::assertCount(3, $all);
        self::assertSame(['EUR', 'USD'], array_map(static fn (ProductMetrics $metrics): string => $metrics->currency->value, $inUse->toArray()));
    }

    public function testFindsNoMetricsInAnEmptyTable(): void
    {
        self::assertCount(0, $this->metrics->search(Criteria::create()));
    }
}
