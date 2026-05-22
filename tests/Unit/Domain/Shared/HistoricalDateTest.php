<?php

declare(strict_types=1);

namespace Atemporal\Tests\Unit\Domain\Shared;

use Atemporal\Domain\Shared\HistoricalDate;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class HistoricalDateTest extends TestCase
{
    public function test_ad_year_within_past_is_accepted(): void
    {
        $date = HistoricalDate::afterChrist(1991);
        $this->assertSame(1991, $date->year());
        $this->assertSame('AD', $date->era());
        $this->assertFalse($date->isBeforeChrist());
        $this->assertSame(1991, $date->signedYear());
    }

    public function test_bc_year_is_accepted_and_signed_negative(): void
    {
        $date = HistoricalDate::beforeChrist(500);
        $this->assertTrue($date->isBeforeChrist());
        $this->assertSame(-500, $date->signedYear());
    }

    public function test_future_ad_year_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        HistoricalDate::afterChrist(3000, now: new DateTimeImmutable('2026-01-01'));
    }

    public function test_year_must_be_positive(): void
    {
        $this->expectException(InvalidArgumentException::class);
        HistoricalDate::afterChrist(0);
    }

    public function test_invalid_month_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        HistoricalDate::afterChrist(2000, month: 13);
    }

    public function test_day_requires_month(): void
    {
        $this->expectException(InvalidArgumentException::class);
        HistoricalDate::afterChrist(2000, day: 15);
    }

    public function test_same_year_comparison_ignores_era_when_signed_year_matches(): void
    {
        $a = HistoricalDate::afterChrist(1991);
        $b = HistoricalDate::afterChrist(1991, month: 6, day: 1);
        $this->assertTrue($a->isSameYearAs($b));
    }

    public function test_bc_is_before_ad(): void
    {
        $this->assertTrue(HistoricalDate::beforeChrist(100)->isBefore(HistoricalDate::afterChrist(1)));
    }
}
