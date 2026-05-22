<?php

declare(strict_types=1);

namespace Atemporal\Persistence\InMemory;

use Atemporal\Domain\Shared\Slug;
use Atemporal\Domain\Topic\Topic;
use Atemporal\Domain\Topic\TopicRepository;

final class InMemoryTopicRepository implements TopicRepository
{
    /** @var array<string, Topic> */
    private array $topics = [];

    public function save(Topic $topic): void
    {
        $this->topics[$topic->slug()->value()] = $topic;
    }

    public function remove(Slug $slug): void
    {
        unset($this->topics[$slug->value()]);
    }

    public function findBySlug(Slug $slug): ?Topic
    {
        return $this->topics[$slug->value()] ?? null;
    }

    /** @return list<Topic> */
    public function all(): array
    {
        return array_values($this->topics);
    }

    public function count(): int
    {
        return count($this->topics);
    }

    /** @internal Used by UnitOfWork for atomic commit semantics. */
    public function snapshot(): array
    {
        return $this->topics;
    }

    /** @internal */
    public function restore(array $snapshot): void
    {
        $this->topics = $snapshot;
    }
}
