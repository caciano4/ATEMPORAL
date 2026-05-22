<?php

declare(strict_types=1);

namespace Atemporal\Domain\Topic;

use Atemporal\Domain\Shared\Slug;

interface TopicRepository
{
    public function save(Topic $topic): void;

    public function remove(Slug $slug): void;

    public function findBySlug(Slug $slug): ?Topic;

    /** @return list<Topic> */
    public function all(): array;
}
