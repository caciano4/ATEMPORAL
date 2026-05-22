<?php

declare(strict_types=1);

namespace Atemporal\Persistence;

use Atemporal\Domain\Shared\Slug;
use Atemporal\Domain\Topic\Topic;

interface UnitOfWork
{
    public function registerSave(Topic $topic): void;

    public function registerRemoval(Slug $slug): void;

    public function hasPending(): bool;

    public function commit(): void;

    public function rollback(): void;
}
