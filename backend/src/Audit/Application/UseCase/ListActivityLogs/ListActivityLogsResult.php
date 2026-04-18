<?php

declare(strict_types=1);

namespace Audit\Application\UseCase\ListActivityLogs;

use Audit\Application\DTO\ActivityLogDto;

final readonly class ListActivityLogsResult
{
    /** @param list<ActivityLogDto> $items */
    public function __construct(
        public array $items,
        public int $page,
        public int $perPage,
        public int $total,
    ) {}

    public function totalPages(): int
    {
        return (int) max(1, ceil($this->total / max(1, $this->perPage)));
    }
}
