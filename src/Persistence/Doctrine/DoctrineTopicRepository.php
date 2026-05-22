<?php

declare(strict_types=1);

namespace Atemporal\Persistence\Doctrine;

use Atemporal\Domain\Shared\Slug;
use Atemporal\Domain\Topic\Topic;
use Atemporal\Domain\Topic\TopicRepository;
use Doctrine\ORM\EntityManagerInterface;

final class DoctrineTopicRepository implements TopicRepository
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function save(Topic $topic): void
    {
        $this->em->persist($topic);
    }

    public function remove(Slug $slug): void
    {
        $topic = $this->findBySlug($slug);
        if ($topic !== null) {
            $this->em->remove($topic);
        }
    }

    public function findBySlug(Slug $slug): ?Topic
    {
        return $this->em->find(Topic::class, $slug);
    }

    /** @return list<Topic> */
    public function all(): array
    {
        return $this->em->getRepository(Topic::class)->findAll();
    }
}
