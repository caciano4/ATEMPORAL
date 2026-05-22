<?php

declare(strict_types=1);

namespace Atemporal\Domain\Topic;

use Atemporal\Domain\Shared\ContentSnippet;
use Atemporal\Domain\Shared\HistoricalDate;
use Atemporal\Domain\Shared\Slug;
use Atemporal\Domain\Timeline\TimelineEvent;
use Atemporal\Domain\Timeline\TimelineEventId;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use DomainException;

final class Topic
{
    /** @var Collection<string, TimelineEvent> */
    private Collection $events;

    private TopicStatus $status = TopicStatus::Draft;

    public function __construct(
        private readonly Slug $slug,
        private ContentSnippet $title,
    ) {
        $this->events = new ArrayCollection();
    }

    public function slug(): Slug
    {
        return $this->slug;
    }

    public function title(): ContentSnippet
    {
        return $this->title;
    }

    public function rename(ContentSnippet $newTitle): void
    {
        $this->guardMutable();
        $this->title = $newTitle;
    }

    public function status(): TopicStatus
    {
        return $this->status;
    }

    public function publish(): void
    {
        if ($this->status === TopicStatus::Archived) {
            throw new DomainException('Archived topic cannot be published.');
        }
        if ($this->events->isEmpty()) {
            throw new DomainException('Cannot publish a topic with no events.');
        }
        $this->status = TopicStatus::Published;
    }

    public function archive(): void
    {
        $this->status = TopicStatus::Archived;
    }

    public function addEvent(
        TimelineEventId $id,
        ContentSnippet $title,
        HistoricalDate $occurredAt,
        ?ContentSnippet $description = null,
    ): TimelineEvent {
        $this->guardMutable();

        if ($this->events->containsKey($id->value())) {
            throw new DomainException(sprintf('Event %s already added.', $id->value()));
        }

        $event = new TimelineEvent($this, $id, $title, $occurredAt, $description);
        $this->events->set($id->value(), $event);
        return $event;
    }

    public function removeEvent(TimelineEventId $id): void
    {
        $this->guardMutable();

        if (!$this->events->containsKey($id->value())) {
            throw new DomainException(sprintf('Event %s not found.', $id->value()));
        }

        $this->events->remove($id->value());
    }

    /** @return list<TimelineEvent> */
    public function events(): array
    {
        $events = $this->events->toArray();
        usort(
            $events,
            static fn (TimelineEvent $a, TimelineEvent $b): int =>
                $a->occurredAt()->signedYear() <=> $b->occurredAt()->signedYear(),
        );
        return array_values($events);
    }

    public function eventCount(): int
    {
        return $this->events->count();
    }

    private function guardMutable(): void
    {
        if ($this->status === TopicStatus::Archived) {
            throw new DomainException('Archived topic is immutable.');
        }
    }
}
