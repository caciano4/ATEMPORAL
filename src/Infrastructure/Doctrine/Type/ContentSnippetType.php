<?php

declare(strict_types=1);

namespace Atemporal\Infrastructure\Doctrine\Type;

use Atemporal\Domain\Shared\ContentSnippet;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

final class ContentSnippetType extends Type
{
    public const NAME = 'content_snippet';

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getStringTypeDeclarationSQL(['length' => ContentSnippet::MAX_LENGTH]);
    }

    public function convertToDatabaseValue($value, AbstractPlatform $platform): ?string
    {
        if ($value === null) {
            return null;
        }
        if (!$value instanceof ContentSnippet) {
            throw new \InvalidArgumentException('Expected ContentSnippet instance.');
        }
        return $value->value();
    }

    public function convertToPHPValue($value, AbstractPlatform $platform): ?ContentSnippet
    {
        return $value === null ? null : ContentSnippet::fromString((string) $value);
    }

    public function getName(): string
    {
        return self::NAME;
    }
}
