<?php

declare(strict_types=1);

namespace Atemporal\Infrastructure\Doctrine\Type;

use Atemporal\Domain\Shared\Slug;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

final class SlugType extends Type
{
    public const NAME = 'slug';

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getStringTypeDeclarationSQL(['length' => 80]);
    }

    public function convertToDatabaseValue($value, AbstractPlatform $platform): ?string
    {
        if ($value === null) {
            return null;
        }
        if (!$value instanceof Slug) {
            throw new \InvalidArgumentException('Expected Slug instance.');
        }
        return $value->value();
    }

    public function convertToPHPValue($value, AbstractPlatform $platform): ?Slug
    {
        return $value === null ? null : Slug::fromString((string) $value);
    }

    public function getName(): string
    {
        return self::NAME;
    }
}
