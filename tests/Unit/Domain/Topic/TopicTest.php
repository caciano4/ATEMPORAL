<?php

declare(strict_types=1);

namespace Atemporal\Tests\Unit\Domain\Topic;

use Atemporal\Domain\Shared\ContentSnippet;
use Atemporal\Domain\Shared\HistoricalDate;
use Atemporal\Domain\Shared\Slug;
use Atemporal\Domain\Timeline\TimelineEvent;
use Atemporal\Domain\Timeline\TimelineEventId;
use Atemporal\Domain\Topic\Topic;
use Atemporal\Domain\Topic\TopicStatus;
use DomainException;
use PHPUnit\Framework\TestCase;

final class TopicTest extends TestCase
{
    public function test_new_topic_is_draft_with_no_events(): void
    {
        $topic = $this->newTopic();
        $this->assertSame(TopicStatus::Draft, $topic->status());
        $this->assertSame(0, $topic->eventCount());
    }

    public function test_add_event_increases_count_and_links_back_to_topic(): void
    {
        $topic = $this->newTopic();
        $event = $topic->addEvent(
            TimelineEventId::generate(),
            ContentSnippet::fromString('Linux criado'),
            HistoricalDate::afterChrist(1991),
        );

        $this->assertSame(1, $topic->eventCount());
        $this->assertSame($topic, $event->topic());
    }

    public function test_events_are_returned_sorted_by_year(): void
    {
        $topic = $this->newTopic();
        $topic->addEvent(TimelineEventId::generate(), ContentSnippet::fromString('Docker'), HistoricalDate::afterChrist(2013));
        $topic->addEvent(TimelineEventId::generate(), ContentSnippet::fromString('Linux'), HistoricalDate::afterChrist(1991));
        $topic->addEvent(TimelineEventId::generate(), ContentSnippet::fromString('Ubuntu'), HistoricalDate::afterChrist(2004));

        $years = array_map(
            static fn (TimelineEvent $e): int => $e->occurredAt()->year(),
            $topic->events(),
        );
        $this->assertSame([1991, 2004, 2013], $years);
    }

    public function test_cannot_add_same_event_id_twice(): void
    {
        $topic = $this->newTopic();
        $id = TimelineEventId::generate();
        $topic->addEvent($id, ContentSnippet::fromString('Linux'), HistoricalDate::afterChrist(1991));

        $this->expectException(DomainException::class);
        $topic->addEvent($id, ContentSnippet::fromString('Outro'), HistoricalDate::afterChrist(1992));
    }

    public function test_publish_requires_at_least_one_event(): void
    {
        $this->expectException(DomainException::class);
        $this->newTopic()->publish();
    }

    public function test_publish_sets_status(): void
    {
        $topic = $this->newTopic();
        $topic->addEvent(TimelineEventId::generate(), ContentSnippet::fromString('Linux'), HistoricalDate::afterChrist(1991));
        $topic->publish();
        $this->assertSame(TopicStatus::Published, $topic->status());
    }

    public function test_archived_topic_is_immutable(): void
    {
        $topic = $this->newTopic();
        $topic->archive();

        $this->expectException(DomainException::class);
        $topic->addEvent(TimelineEventId::generate(), ContentSnippet::fromString('Linux'), HistoricalDate::afterChrist(1991));
    }

    public function test_archived_cannot_be_published(): void
    {
        $topic = $this->newTopic();
        $topic->archive();

        $this->expectException(DomainException::class);
        $topic->publish();
    }

    public function test_remove_event(): void
    {
        $topic = $this->newTopic();
        $id = TimelineEventId::generate();
        $topic->addEvent($id, ContentSnippet::fromString('Linux'), HistoricalDate::afterChrist(1991));
        $topic->removeEvent($id);
        $this->assertSame(0, $topic->eventCount());
    }

    private function newTopic(): Topic
    {
        return new Topic(
            Slug::fromString('linux'),
            ContentSnippet::fromString('História do Linux'),
        );
    }
}
