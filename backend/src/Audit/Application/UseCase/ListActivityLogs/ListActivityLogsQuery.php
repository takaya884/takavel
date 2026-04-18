<?php

declare(strict_types=1);

namespace Audit\Application\UseCase\ListActivityLogs;

final readonly class ListActivityLogsQuery
{
    public function __construct(
        public int $page = 1,
        public int $perPage = 20,
        public ?int $actorId = null,
        public ?string $action = null,
        public ?string $subjectType = null,
        public ?string $from = null,
        public ?string $to = null,
        public string $sort = '-created_at',
    ) {}
}
