<?php

namespace App\Shared\Core\Domain\Model;

use App\Shared\Core\Domain\Error\InvalidSearchTerm;
use App\Shared\Core\Domain\Model\StringObject;

/**
 * The text that the user searches for, such as a part of a name.
 */
final readonly class SearchTerm extends StringObject
{
    public const int MAX_LENGTH = 100;

    public function __construct(string $value)
    {
        $value = trim($value);

        if ('' === $value) {
            throw InvalidSearchTerm::empty();
        }

        if (mb_strlen($value) > self::MAX_LENGTH) {
            throw InvalidSearchTerm::tooLong(self::MAX_LENGTH);
        }

        parent::__construct($value);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
