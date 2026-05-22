<?php

declare(strict_types=1);

namespace Atemporal\Domain\Shared;

use DateTimeImmutable;
use InvalidArgumentException;

final class HistoricalDate
{
    public const ERA_BC = 'BC';
    public const ERA_AD = 'AD';

    private function __construct(
        private readonly int $year,
        private readonly string $era,
        private readonly ?int $month,
        private readonly ?int $day,
    ) {
    }

    public static function afterChrist(int $year, ?int $month = null, ?int $day = null, ?DateTimeImmutable $now = null): self
    {
        return self::create($year, self::ERA_AD, $month, $day, $now);
    }

    public static function beforeChrist(int $year, ?int $month = null, ?int $day = null): self
    {
        return self::create($year, self::ERA_BC, $month, $day, null);
    }

    private static function create(int $year, string $era, ?int $month, ?int $day, ?DateTimeImmutable $now): self
    {
        if ($year <= 0) {
            throw new InvalidArgumentException('Year must be a positive integer; use bc() for BC years.');
        }

        if ($era === self::ERA_AD) {
            $currentYear = (int) ($now ?? new DateTimeImmutable())->format('Y');
            if ($year > $currentYear) {
                throw new InvalidArgumentException(sprintf('Year %d is in the future.', $year));
            }
        }

        if ($month !== null && ($month < 1 || $month > 12)) {
            throw new InvalidArgumentException('Month must be between 1 and 12.');
        }

        if ($day !== null) {
            if ($month === null) {
                throw new InvalidArgumentException('Day requires a month.');
            }
            if ($day < 1 || $day > 31) {
                throw new InvalidArgumentException('Day must be between 1 and 31.');
            }
        }

        return new self($year, $era, $month, $day);
    }

    public function year(): int
    {
        return $this->year;
    }

    public function era(): string
    {
        return $this->era;
    }

    public function isBeforeChrist(): bool
    {
        return $this->era === self::ERA_BC;
    }

    public function signedYear(): int
    {
        return $this->isBeforeChrist() ? -$this->year : $this->year;
    }

    public function isSameYearAs(self $other): bool
    {
        return $this->signedYear() === $other->signedYear();
    }

    public function isBefore(self $other): bool
    {
        return $this->signedYear() < $other->signedYear();
    }
}
