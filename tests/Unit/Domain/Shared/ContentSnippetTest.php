<?php

declare(strict_types=1);

namespace Atemporal\Tests\Unit\Domain\Shared;

use Atemporal\Domain\Shared\ContentSnippet;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ContentSnippetTest extends TestCase
{
    public function test_accepts_normal_text(): void
    {
        $snippet = ContentSnippet::fromString('Linux foi criado em 1991.');
        $this->assertSame('Linux foi criado em 1991.', $snippet->value());
    }

    public function test_collapses_whitespace(): void
    {
        $snippet = ContentSnippet::fromString("  Linux   foi\ncriado  ");
        $this->assertSame('Linux foi criado', $snippet->value());
    }

    public function test_rejects_too_short(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ContentSnippet::fromString('ab');
    }

    public function test_rejects_too_long(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ContentSnippet::fromString(str_repeat('a', ContentSnippet::MAX_LENGTH + 1));
    }
}
