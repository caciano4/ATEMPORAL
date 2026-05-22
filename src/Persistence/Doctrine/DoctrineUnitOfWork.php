<?php

declare(strict_types=1);

namespace Atemporal\Persistence\Doctrine;

use Atemporal\Domain\Shared\Slug;
use Atemporal\Domain\Topic\Topic;
use Atemporal\Domain\Topic\TopicRepository;
use Atemporal\Persistence\UnitOfWork;
use Doctrine\ORM\EntityManagerInterface;
use RuntimeException;
use Throwable;

final class DoctrineUnitOfWork implements UnitOfWork
{
    /** @var array<string, Topic> */
    private array $scheduledSaves = [];

    /** @var array<string, Slug> */
    private array $scheduledRemovals = [];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly TopicRepository $topics,
    ) {
    }

    public function registerSave(Topic $topic): void
    {
        $key = $topic->slug()->value();
        unset($this->scheduledRemovals[$key]);
        $this->scheduledSaves[$key] = $topic;
    }

    public function registerRemoval(Slug $slug): void
    {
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

        $this->em->wrapInTransaction(function () {
            foreach ($this->scheduledSaves as $topic) {
                $this->topics->save($topic);
            }
            foreach ($this->scheduledRemovals as $slug) {
                $this->topics->remove($slug);
            }
            $this->em->flush();
        });

        $this->scheduledSaves = [];
        $this->scheduledRemovals = [];
    }

    public function rollback(): void
    {
        $this->scheduledSaves = [];
        $this->scheduledRemovals = [];
        $this->em->clear();
    }
}
