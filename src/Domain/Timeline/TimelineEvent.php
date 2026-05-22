<?php

declare(strict_types=1);

namespace Atemporal\Domain\Timeline;

use Atemporal\Domain\Shared\ContentSnippet;
use Atemporal\Domain\Shared\HistoricalDate;
use Atemporal\Domain\Topic\Topic;

final class TimelineEvent
{
    public function __construct(
        private readonly Topic $topic,
        private readonly TimelineEventId $id,
        private readonly ContentSnippet $title,
        private readonly HistoricalDate $occurredAt,
        private readonly ?ContentSnippet $description = null,
    ) {
    }

    public function id(): TimelineEventId
    {
        return $this->id;
    }

    public function topic(): Topic
    {
        return $this->topic;
    }

    public function title(): ContentSnippet
    {
        return $this->title;
    }

    public function occurredAt(): HistoricalDate
    {
        return $this->occurredAt;
    }

    public function description(): ?ContentSnippet
    {
        return $this->description;
    }

    public function happenedSameYearAs(self $other): bool
    {
        return $this->occurredAt->isSameYearAs($other->occurredAt);
    }
}
