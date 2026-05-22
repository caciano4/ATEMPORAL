<?php

declare(strict_types=1);

namespace Atemporal\Domain\Timeline;

use InvalidArgumentException;
use Random\Randomizer;

final class TimelineEventId
{
    private function __construct(private readonly string $value)
    {
    }

    public static function generate(?Randomizer $randomizer = null): self
    {
        $randomizer ??= new Randomizer();
        $bytes = $randomizer->getBytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);
        $uuid = sprintf('%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12),
        );
        return new self($uuid);
    }

    public static function fromString(string $value): self
    {
        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $value) !== 1) {
            throw new InvalidArgumentException(sprintf('"%s" is not a valid UUID.', $value));
        }
        return new self($value);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
