<?php

declare(strict_types=1);

namespace Audit\Domain\Repository;

use Audit\Domain\Model\ActivityLog;
use IdentityAccess\Domain\ValueObject\UserId;

interface ActivityLogRepository
{
    public function findById(int $id): ?ActivityLog;

    public function save(ActivityLog $log): ActivityLog;

    /**
     * @return array{items: list<ActivityLog>, total: int}
     */
    public function paginate(
        int $page,
        int $perPage,
        ?UserId $actorId = null,
        ?string $action = null,
        ?string $subjectType = null,
        ?\DateTimeImmutable $from = null,
        ?\DateTimeImmutable $to = null,
        string $sort = '-created_at',
    ): array;
}
