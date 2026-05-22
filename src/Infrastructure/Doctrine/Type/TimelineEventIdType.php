<?php

declare(strict_types=1);

namespace Atemporal\Infrastructure\Doctrine\Type;

use Atemporal\Domain\Timeline\TimelineEventId;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

final class TimelineEventIdType extends Type
{
    public const NAME = 'timeline_event_id';

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getStringTypeDeclarationSQL(['length' => 36, 'fixed' => true]);
    }

    public function convertToDatabaseValue($value, AbstractPlatform $platform): ?string
    {
        if ($value === null) {
            return null;
        }
        if (!$value instanceof TimelineEventId) {
            throw new \InvalidArgumentException('Expected TimelineEventId instance.');
        }
        return $value->value();
    }

    public function convertToPHPValue($value, AbstractPlatform $platform): ?TimelineEventId
    {
        return $value === null ? null : TimelineEventId::fromString((string) $value);
    }

    public function getName(): string
    {
        return self::NAME;
    }
}
