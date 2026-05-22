<?php

declare(strict_types=1);

namespace Atemporal\Persistence\InMemory;

use Atemporal\Domain\Shared\Slug;
use Atemporal\Domain\Topic\Topic;
use Atemporal\Persistence\UnitOfWork;
use RuntimeException;
use Throwable;

final class InMemoryUnitOfWork implements UnitOfWork
{
    /** @var array<string, Topic> */
    private array $scheduledSaves = [];

    /** @var array<string, Slug> */
    private array $scheduledRemovals = [];

    private bool $committing = false;

    public function __construct(private readonly InMemoryTopicRepository $topics)
    {
    }

    public function registerSave(Topic $topic): void
    {
        $this->guardNotCommitting();
        $key = $topic->slug()->value();
        unset($this->scheduledRemovals[$key]);
        $this->scheduledSaves[$key] = $topic;
    }

    public function registerRemoval(Slug $slug): void
    {
        $this->guardNotCommitting();
        $key = $slug->value();
        unset($this->scheduledSaves[$key]);
        $this->scheduledRemovals[$key] = $slug;
    }

    public function hasPending(): bool
    {
        return $this->scheduledSaves !== [] || $this->scheduledRemovals !== [];
    }

    public function commit(): void
    {
        if (!$this->hasPending()) {
            return;
        }

        $snapshot = $this->topics->snapshot();
        $this->committing = true;

        try {
            foreach ($this->scheduledSaves as $topic) {
                $this->topics->save($topic);
            }
            foreach ($this->scheduledRemovals as $slug) {
                $this->topics->remove($slug);
            }
        } catch (Throwable $e) {
            $this->topics->restore($snapshot);
            $this->committing = false;
            throw new RuntimeException('UnitOfWork commit failed, repository rolled back.', 0, $e);
        }

        $this->scheduledSaves = [];
        $this->scheduledRemovals = [];
        $this->committing = false;
    }

    public function rollback(): void
    {
        $this->scheduledSaves = [];
        $this->scheduledRemovals = [];
    }

    private function guardNotCommitting(): void
    {
        if ($this->committing) {
            throw new RuntimeException('Cannot register changes during commit.');
        }
    }
}
