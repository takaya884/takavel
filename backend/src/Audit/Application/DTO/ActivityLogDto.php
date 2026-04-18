<?php

declare(strict_types=1);

namespace Audit\Application\DTO;

use Audit\Domain\Model\ActivityLog;

final readonly class ActivityLogDto
{
    public function __construct(
        public int $id,
        public ?int $userId,
        public string $action,
        public ?string $subjectType,
        public ?int $subjectId,
        public array $context,
        public ?string $ip,
        public ?string $userAgent,
        public ?string $createdAt,
    ) {}

    public static function fromDomain(ActivityLog $log): self
    {
        return new self(
            id: $log->id() ?? 0,
            userId: $log->actorId()?->value,
            action: (string) $log->action(),
            subjectType: $log->subject()?->type,
            subjectId: $log->subject()?->id,
            context: $log->context(),
            ip: $log->ip(),
            userAgent: $log->userAgent(),
            createdAt: $log->createdAt()?->format(\DateTimeInterface::ATOM),
        );
    }
}
