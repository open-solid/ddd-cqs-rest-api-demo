<?php

namespace App\Store\Product\Application\Product\Delete;

use App\Store\Product\Domain\Model\ProductId;
use OpenSolid\Core\Application\Command\Message\Command;

/**
 * @extends Command<void>
 */
final readonly class DeleteProduct extends Command
{
    public function __construct(
        public ProductId $id,
    ) {
    }
}
