<?php

namespace Api\Tests\Presentation\Product;

use Api\Presentation\Product\GetProductsParams;
use App\Shared\Core\Domain\Model\CurrencyCode;
use App\Shared\Core\Domain\Model\Pagination;
use App\Shared\Core\Domain\Model\SearchTerm;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class GetProductsParamsTest extends TestCase
{
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        $this->validator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
    }

    public function testTheDefaultParametersGiveTheFirstPageOfAllProducts(): void
    {
        $params = new GetProductsParams();

        $query = $params->toQuery();

        self::assertSame([], $this->invalidProperties($params));
        self::assertTrue($query->pagination->equals(new Pagination(1, 20)));
        self::assertNull($query->search);
        self::assertNull($query->currency);
    }

    public function testGivesTheValuesToTheQuery(): void
    {
        $params = self::params(page: 3, itemsPerPage: 50, search: ' key ', currency: 'EUR');

        $query = $params->toQuery();

        self::assertSame([], $this->invalidProperties($params));
        self::assertTrue($query->pagination->equals(new Pagination(3, 50)));
        self::assertNotNull($query->search);
        self::assertTrue($query->search->equals(new SearchTerm('key')));
        self::assertNotNull($query->currency);
        self::assertTrue($query->currency->equals(new CurrencyCode('EUR')));
    }

    #[TestWith(['', ''])]
    #[TestWith(['   ', ''])]
    public function testAnEmptyValueIsNoFilter(string $search, string $currency): void
    {
        $params = self::params(search: $search, currency: $currency);

        $query = $params->toQuery();

        self::assertSame([], $this->invalidProperties($params));
        self::assertNull($query->search);
        self::assertNull($query->currency);
    }

    public function testAcceptsTheLimitsOfTheValueObjects(): void
    {
        $params = self::params(itemsPerPage: Pagination::MAX_SIZE, search: str_repeat('a', SearchTerm::MAX_LENGTH));

        self::assertSame([], $this->invalidProperties($params));
        self::assertSame(Pagination::MAX_SIZE, $params->toQuery()->pagination->size);
    }

    /**
     * Each value that a value object rejects has a constraint, so toQuery() does not throw for
     * valid parameters.
     */
    #[TestWith(['page', 0])]
    #[TestWith(['page', -1])]
    #[TestWith(['itemsPerPage', 0])]
    #[TestWith(['itemsPerPage', 101])]
    #[TestWith(['search', 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa'])]
    #[TestWith(['currency', 'usd'])]
    #[TestWith(['currency', 'US'])]
    #[TestWith(['currency', 'USDX'])]
    #[TestWith(['currency', "USD\n"])]
    public function testRejectsAValueThatIsNotValid(string $property, int|string $value): void
    {
        $params = new GetProductsParams();
        $params->{$property} = $value;

        self::assertSame([$property], $this->invalidProperties($params));
    }

    private static function params(int $page = 1, int $itemsPerPage = 20, ?string $search = null, ?string $currency = null): GetProductsParams
    {
        $params = new GetProductsParams();
        $params->page = $page;
        $params->itemsPerPage = $itemsPerPage;
        $params->search = $search;
        $params->currency = $currency;

        return $params;
    }

    /**
     * @return list<string>
     */
    private function invalidProperties(GetProductsParams $params): array
    {
        $properties = [];

        foreach ($this->validator->validate($params) as $violation) {
            $properties[] = $violation->getPropertyPath();
        }

        return $properties;
    }
}
