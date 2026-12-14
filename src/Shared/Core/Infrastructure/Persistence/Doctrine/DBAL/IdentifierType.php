<?php

namespace App\Shared\Core\Infrastructure\Persistence\Doctrine\DBAL;

use App\Shared\Core\Domain\Model\Identifier;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use OpenSolid\Core\Infrastructure\Persistence\Doctrine\DBAL\GenericType;

/**
 * OpenSolid registers this type once for each concrete Identifier class,
 * and maps the entity fields of these classes to the type.
 *
 * @extends GenericType<Identifier>
 */
final class IdentifierType extends GenericType
{
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getGuidTypeDeclarationSQL($column);
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?Identifier
    {
        if (null === $value || $value instanceof Identifier) {
            return $value;
        }

        return new ($this->getClass())($value);
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        return $value instanceof Identifier ? $value->value : $value;
    }
}
