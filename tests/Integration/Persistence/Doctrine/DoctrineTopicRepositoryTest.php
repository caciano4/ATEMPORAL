<?php

declare(strict_types=1);

namespace Atemporal\Tests\Integration\Persistence\Doctrine;

use Atemporal\Domain\Shared\ContentSnippet;
use Atemporal\Domain\Shared\HistoricalDate;
use Atemporal\Domain\Shared\Slug;
use Atemporal\Domain\Timeline\TimelineEvent;
use Atemporal\Domain\Timeline\TimelineEventId;
use Atemporal\Domain\Topic\Topic;
use Atemporal\Domain\Topic\TopicStatus;
use Atemporal\Infrastructure\Doctrine\EntityManagerFactory;
use Atemporal\Persistence\Doctrine\DoctrineTopicRepository;
use Atemporal\Persistence\Doctrine\DoctrineUnitOfWork;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\TestCase;

final class DoctrineTopicRepositoryTest extends TestCase
{
    private EntityManagerInterface $em;
    private DoctrineTopicRepository $repo;
    private DoctrineUnitOfWork $uow;

    protected function setUp(): void
    {
        $this->em = EntityManagerFactory::create([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ]);

        $schemaTool = new SchemaTool($this->em);
        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        $schemaTool->createSchema($metadata);

        $this->repo = new DoctrineTopicRepository($this->em);
        $this->uow = new DoctrineUnitOfWork($this->em, $this->repo);
    }

    public function test_round_trip_persists_topic_with_events_and_value_objects(): void
    {
        $topic = new Topic(
            Slug::fromString('linux'),
            ContentSnippet::fromString('História do Linux'),
        );
        $topic->addEvent(
            TimelineEventId::generate(),
            ContentSnippet::fromString('Linux criado por Linus Torvalds'),
            HistoricalDate::afterChrist(1991),
        );
        $topic->addEvent(
            TimelineEventId::generate(),
            ContentSnippet::fromString('Kernel 1.0 lançado'),
            HistoricalDate::afterChrist(1994),
            ContentSnippet::fromString('Marco da maturidade do kernel.'),
        );
        $topic->addEvent(
            TimelineEventId::generate(),
            ContentSnippet::fromString('Ubuntu lançado'),
            HistoricalDate::afterChrist(2004),
        );
        $topic->publish();

        $this->uow->registerSave($topic);
        $this->uow->commit();

        $this->em->clear();

        $loaded = $this->repo->findBySlug(Slug::fromString('linux'));

        $this->assertNotNull($loaded);
        $this->assertSame('linux', $loaded->slug()->value());
        $this->assertSame('História do Linux', $loaded->title()->value());
        $this->assertSame(TopicStatus::Published, $loaded->status());
        $this->assertSame(3, $loaded->eventCount());

        $events = $loaded->events();
        $this->assertSame([1991, 1994, 2004], array_map(
            static fn (TimelineEvent $e): int => $e->occurredAt()->year(),
            $events,
        ));
        $this->assertSame('AD', $events[0]->occurredAt()->era());
        $this->assertInstanceOf(ContentSnippet::class, $events[1]->description());
        $this->assertSame('Marco da maturidade do kernel.', $events[1]->description()->value());
    }

    public function test_pending_changes_not_visible_before_commit(): void
    {
        $topic = $this->buildLinuxTopic();
        $this->uow->registerSave($topic);

        $this->em->clear();
        $this->assertNull($this->repo->findBySlug(Slug::fromString('linux')));
    }

    public function test_remove_topic(): void
    {
        $topic = $this->buildLinuxTopic();
        $this->uow->registerSave($topic);
        $this->uow->commit();
        $this->em->clear();

        $this->uow->registerRemoval(Slug::fromString('linux'));
        $this->uow->commit();
        $this->em->clear();

        $this->assertNull($this->repo->findBySlug(Slug::fromString('linux')));
    }

    public function test_multiple_topics_persisted_in_single_commit(): void
    {
        $this->uow->registerSave($this->buildLinuxTopic());
        $this->uow->registerSave($this->buildDockerTopic());
        $this->uow->commit();
        $this->em->clear();

        $this->assertCount(2, $this->repo->all());
    }

    private function buildLinuxTopic(): Topic
    {
        $topic = new Topic(
            Slug::fromString('linux'),
            ContentSnippet::fromString('História do Linux'),
        );
        $topic->addEvent(
            TimelineEventId::generate(),
            ContentSnippet::fromString('Linux criado'),
            HistoricalDate::afterChrist(1991),
        );
        $topic->publish();
        return $topic;
    }

    private function buildDockerTopic(): Topic
    {
        $topic = new Topic(
            Slug::fromString('docker'),
            ContentSnippet::fromString('História do Docker'),
        );
        $topic->addEvent(
            TimelineEventId::generate(),
            ContentSnippet::fromString('Docker populariza containers'),
            HistoricalDate::afterChrist(2013),
        );
        $topic->publish();
        return $topic;
    }
}
