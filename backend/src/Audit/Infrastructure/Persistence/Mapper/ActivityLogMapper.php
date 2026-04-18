<?php

declare(strict_types=1);

namespace Audit\Infrastructure\Persistence\Mapper;

use Audit\Domain\Model\ActivityLog;
use Audit\Domain\ValueObject\Action;
use Audit\Domain\ValueObject\SubjectRef;
use Audit\Infrastructure\Persistence\Eloquent\ActivityLogEloquent;
use IdentityAccess\Domain\ValueObject\UserId;

final class ActivityLogMapper
{
    public static function toDomain(ActivityLogEloquent $row): ActivityLog
    {
        $subject = null;
        if ($row->subject_type !== null && $row->subject_id !== null) {
            $subject = new SubjectRef((string) $row->subject_type, (int) $row->subject_id);
        }

        return ActivityLog::reconstitute(
            id: (int) $row->id,
            actorId: $row->user_id !== null ? new UserId((int) $row->user_id) : null,
            action: new Action((string) $row->action),
            subject: $subject,
            context: is_array($row->context) ? $row->context : [],
            ip: $row->ip !== null ? (string) $row->ip : null,
            userAgent: $row->user_agent !== null ? (string) $row->user_agent : null,
            createdAt: $row->created_at ? \DateTimeImmutable::createFromInterface($row->created_at) : null,
        );
    }

    public static function applyToEloquent(ActivityLog $log, ActivityLogEloquent $row): void
    {
        $row->user_id      = $log->actorId()?->value;
        $row->action       = (string) $log->action();
        $row->subject_type = $log->subject()?->type;
        $row->subject_id   = $log->subject()?->id;
        $row->context      = $log->context();
        $row->ip           = $log->ip();
        $row->user_agent   = $log->userAgent();
    }
}
