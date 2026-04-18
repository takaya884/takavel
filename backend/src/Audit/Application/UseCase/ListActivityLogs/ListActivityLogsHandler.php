<?php

declare(strict_types=1);

namespace Audit\Application\UseCase\ListActivityLogs;

use Audit\Application\DTO\ActivityLogDto;
use Audit\Domain\Repository\ActivityLogRepository;
use IdentityAccess\Domain\ValueObject\UserId;

final readonly class ListActivityLogsHandler
{
    public function __construct(private ActivityLogRepository $logs) {}

    public function handle(ListActivityLogsQuery $q): ListActivityLogsResult
    {
        $page = max(1, $q->page);
        $per = min(100, max(1, $q->perPage));

        $from = $q->from ? new \DateTimeImmutable($q->from) : null;
        $to   = $q->to ? new \DateTimeImmutable($q->to) : null;

        $res = $this->logs->paginate(
            page: $page,
            perPage: $per,
            actorId: $q->actorId !== null ? new UserId($q->actorId) : null,
            action: $q->action,
            subjectType: $q->subjectType,
            from: $from,
            to: $to,
            sort: $q->sort,
        );

        return new ListActivityLogsResult(
            items: array_map(static fn ($l) => ActivityLogDto::fromDomain($l), $res['items']),
            page: $page,
            perPage: $per,
            total: $res['total'],
        );
    }
}
