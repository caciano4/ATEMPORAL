<?php

declare(strict_types=1);

namespace Atemporal\Domain\Topic;

enum TopicStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';
}
