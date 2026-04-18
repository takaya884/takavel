<?php

declare(strict_types=1);

namespace Audit\Application\UseCase\GetActivityLog;

use Audit\Application\DTO\ActivityLogDto;
use Audit\Domain\Exception\ActivityLogNotFoundException;
use Audit\Domain\Repository\ActivityLogRepository;

final readonly class GetActivityLogHandler
{
    public function __construct(private ActivityLogRepository $logs) {}

    public function handle(GetActivityLogQuery $q): ActivityLogDto
    {
        $log = $this->logs->findById($q->id);
        if ($log === null) {
            throw new ActivityLogNotFoundException($q->id);
        }
        return ActivityLogDto::fromDomain($log);
    }
}
