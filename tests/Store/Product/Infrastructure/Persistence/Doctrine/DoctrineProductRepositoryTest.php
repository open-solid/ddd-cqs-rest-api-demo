<?php

namespace App\Tests\Store\Product\Infrastructure\Persistence\Doctrine;

use Admin\Tests\AdminKernelTestCase;
use App\Store\Product\Infrastructure\Persistence\Doctrine\DoctrineProductRepository;
use App\Tests\Store\Product\Domain\Model\ProductMother;
use Doctrine\ORM\EntityManagerInterface;

final class DoctrineProductRepositoryTest extends AdminKernelTestCase
{
    private EntityManagerInterface $em;
    private DoctrineProductRepository $products;

    protected function setUp(): void
    {
        $this->em = self::createSchema();
        $this->products = new DoctrineProductRepository($this->em);
    }

    public function testCountsTheProductsOfEachCurrency(): void
    {
        $this->products->add(ProductMother::create(name: 'Keyboard', currency: 'USD'));
        $this->products->add(ProductMother::create(name: 'Mouse', currency: 'USD'));
        $this->products->add(ProductMother::create(name: 'Screen', currency: 'EUR'));
        $this->em->flush();

        $counts = $this->products->countByCurrency();
        ksort($counts);

        self::assertSame(['EUR' => 1, 'USD' => 2], $counts);
    }

    public function testCountsNoCurrencyWithoutProducts(): void
    {
        self::assertSame([], $this->products->countByCurrency());
    }
}
