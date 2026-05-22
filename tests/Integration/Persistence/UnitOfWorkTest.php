<?php

declare(strict_types=1);

namespace Atemporal\Tests\Integration\Persistence;

use Atemporal\Domain\Shared\ContentSnippet;
use Atemporal\Domain\Shared\HistoricalDate;
use Atemporal\Domain\Shared\Slug;
use Atemporal\Domain\Timeline\TimelineEvent;
use Atemporal\Domain\Timeline\TimelineEventId;
use Atemporal\Domain\Topic\Topic;
use Atemporal\Persistence\InMemory\InMemoryTopicRepository;
use Atemporal\Persistence\InMemory\InMemoryUnitOfWork;
use PHPUnit\Framework\TestCase;

final class UnitOfWorkTest extends TestCase
{
    private InMemoryTopicRepository $repo;
    private InMemoryUnitOfWork $uow;

    protected function setUp(): void
    {
        $this->repo = new InMemoryTopicRepository();
        $this->uow = new InMemoryUnitOfWork($this->repo);
    }

    public function test_pending_changes_are_not_visible_before_commit(): void
    {
        $this->uow->registerSave($this->buildLinuxTopic());

        $this->assertSame(0, $this->repo->count());
        $this->assertTrue($this->uow->hasPending());
    }

    public function test_commit_persists_topic_with_all_events_atomically(): void
    {
        $topic = $this->buildLinuxTopic();
        $this->uow->registerSave($topic);
        $this->uow->commit();

        $loaded = $this->repo->findBySlug(Slug::fromString('linux'));
        $this->assertNotNull($loaded);
        $this->assertSame(3, $loaded->eventCount());
        $this->assertFalse($this->uow->hasPending());
    }

    public function test_rollback_discards_pending_changes(): void
    {
        $this->uow->registerSave($this->buildLinuxTopic());
        $this->uow->rollback();
        $this->uow->commit();

        $this->assertSame(0, $this->repo->count());
    }

    public function test_register_save_then_removal_keeps_only_removal(): void
    {
        $topic = $this->buildLinuxTopic();
        $this->uow->registerSave($topic);
        $this->uow->registerRemoval($topic->slug());
        $this->uow->commit();

        $this->assertNull($this->repo->findBySlug($topic->slug()));
    }

    public function test_remove_existing_topic(): void
    {
        $topic = $this->buildLinuxTopic();
        $this->repo->save($topic);

        $this->uow->registerRemoval($topic->slug());
        $this->uow->commit();

        $this->assertSame(0, $this->repo->count());
    }

    public function test_full_flow_multiple_topics_in_single_commit(): void
    {
        $this->uow->registerSave($this->buildLinuxTopic());
        $this->uow->registerSave($this->buildDockerTopic());
        $this->uow->commit();

        $this->assertSame(2, $this->repo->count());
        $this->assertNotNull($this->repo->findBySlug(Slug::fromString('linux')));
        $this->assertNotNull($this->repo->findBySlug(Slug::fromString('docker')));
    }

    public function test_commit_with_no_pending_is_noop(): void
    {
        $this->uow->commit();
        $this->assertSame(0, $this->repo->count());
    }

    private function buildLinuxTopic(): Topic
    {
        $topic = new Topic(
            Slug::fromString('linux'),
            ContentSnippet::fromString('História do Linux'),
        );
        $this->addEvent($topic, 'Linux criado por Linus Torvalds', HistoricalDate::afterChrist(1991));
        $this->addEvent($topic, 'Kernel 1.0 lançado', HistoricalDate::afterChrist(1994));
        $this->addEvent($topic, 'Ubuntu lançado', HistoricalDate::afterChrist(2004));
        $topic->publish();
        return $topic;
    }

    private function buildDockerTopic(): Topic
    {
        $topic = new Topic(
            Slug::fromString('docker'),
            ContentSnippet::fromString('História do Docker'),
        );
        $this->addEvent($topic, 'Docker populariza containers', HistoricalDate::afterChrist(2013));
        $topic->publish();
        return $topic;
    }

    private function addEvent(Topic $topic, string $title, HistoricalDate $date): void
    {
        $topic->addEvent(
            TimelineEventId::generate(),
            ContentSnippet::fromString($title),
            $date,
        );
    }
}
