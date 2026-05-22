<?php

declare(strict_types=1);

namespace Atemporal\Domain\Shared;

use InvalidArgumentException;

final class ContentSnippet
{
    public const MIN_LENGTH = 3;
    public const MAX_LENGTH = 280;

    private function __construct(private readonly string $value)
    {
    }

    public static function fromString(string $value): self
    {
        $normalized = trim(preg_replace('/\s+/', ' ', $value) ?? '');
        $length = mb_strlen($normalized);

        if ($length < self::MIN_LENGTH) {
            throw new InvalidArgumentException(sprintf('Snippet must be at least %d characters.', self::MIN_LENGTH));
        }

        if ($length > self::MAX_LENGTH) {
            throw new InvalidArgumentException(sprintf('Snippet cannot exceed %d characters.', self::MAX_LENGTH));
        }

        return new self($normalized);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function length(): int
    {
        return mb_strlen($this->value);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
