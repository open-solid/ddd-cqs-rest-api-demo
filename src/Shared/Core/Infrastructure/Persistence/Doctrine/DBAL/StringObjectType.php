<?php

namespace App\Shared\Core\Infrastructure\Persistence\Doctrine\DBAL;

use App\Shared\Core\Domain\Model\StringObject;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use OpenSolid\Core\Infrastructure\Persistence\Doctrine\DBAL\GenericType;

/**
 * OpenSolid registers this type once for each concrete StringObject class,
 * and maps the entity fields of these classes to the type.
 *
 * @extends GenericType<StringObject>
 */
final class StringObjectType extends GenericType
{
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getStringTypeDeclarationSQL($column);
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?StringObject
    {
        if (null === $value || $value instanceof StringObject) {
            return $value;
        }

        return new ($this->getClass())($value);
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        return $value instanceof StringObject ? $value->value : $value;
    }
}
