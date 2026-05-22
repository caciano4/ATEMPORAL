<?php

declare(strict_types=1);

namespace Atemporal\Tests\Unit\Domain\Shared;

use Atemporal\Domain\Shared\Slug;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SlugTest extends TestCase
{
    public function test_accepts_valid_slug(): void
    {
        $slug = Slug::fromString('historia-do-linux');
        $this->assertSame('historia-do-linux', $slug->value());
        $this->assertSame('historia-do-linux', (string) $slug);
    }

    public function test_equality(): void
    {
        $this->assertTrue(Slug::fromString('cafe')->equals(Slug::fromString('cafe')));
        $this->assertFalse(Slug::fromString('cafe')->equals(Slug::fromString('cha')));
    }

    /** @return iterable<string, array{string}> */
    public static function invalidSlugs(): iterable
    {
        yield 'empty' => [''];
        yield 'whitespace' => ['   '];
        yield 'uppercase' => ['Linux'];
        yield 'spaces' => ['historia do linux'];
        yield 'leading hyphen' => ['-linux'];
        yield 'trailing hyphen' => ['linux-'];
        yield 'double hyphen' => ['historia--linux'];
        yield 'accents' => ['história'];
        yield 'too long' => [str_repeat('a', 81)];
    }

    #[DataProvider('invalidSlugs')]
    public function test_rejects_invalid_slug(string $value): void
    {
        $this->expectException(InvalidArgumentException::class);
        Slug::fromString($value);
    }
}
