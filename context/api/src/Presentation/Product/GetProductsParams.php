<?php

namespace Api\Presentation\Product;

use App\Shared\Core\Domain\Model\CurrencyCode;
use App\Shared\Core\Domain\Model\Pagination;
use App\Shared\Core\Domain\Model\SearchTerm;
use App\Store\Product\Application\Product\Search\SearchProducts;
use OpenSolid\OpenApiBundle\Attribute\Param;
use OpenSolid\OpenApiBundle\Model\PaginationParams;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The query parameters of the list of products. The constraints repeat the rules of the value
 * objects, so a value that is not valid gives a 422 response.
 */
final class GetProductsParams
{
    use PaginationParams;

    #[Param(description: 'A part of the product name. An empty value gives all names.')]
    #[Assert\Length(max: SearchTerm::MAX_LENGTH)]
    public ?string $search = null;

    #[Param(description: 'The ISO 4217 code of the currency of the price. An empty value gives all currencies.', example: 'USD')]
    #[Assert\Regex('/^[A-Z]{3}$/D', message: 'This value is not an ISO 4217 currency code, such as USD.')]
    public ?string $currency = null;

    /**
     * Call this method for valid parameters only.
     */
    public function toQuery(): SearchProducts
    {
        $search = trim($this->search ?? '');
        $currency = $this->currency ?? '';

        return new SearchProducts(
            new Pagination($this->page, $this->itemsPerPage),
            '' === $search ? null : new SearchTerm($search),
            '' === $currency ? null : new CurrencyCode($currency),
        );
    }
}
