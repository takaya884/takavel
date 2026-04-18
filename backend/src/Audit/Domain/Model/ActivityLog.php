<?php

declare(strict_types=1);

namespace Audit\Domain\Model;

use Audit\Domain\ValueObject\Action;
use Audit\Domain\ValueObject\SubjectRef;
use IdentityAccess\Domain\ValueObject\UserId;

final class ActivityLog
{
    private function __construct(
        private ?int $id,
        private ?UserId $actorId,
        private Action $action,
        private ?SubjectRef $subject,
        private array $context,
        private ?string $ip,
        private ?string $userAgent,
        private ?\DateTimeImmutable $createdAt,
    ) {}

    public static function record(
        ?UserId $actorId,
        Action $action,
        ?SubjectRef $subject,
        array $context = [],
        ?string $ip = null,
        ?string $userAgent = null,
    ): self {
        return new self(null, $actorId, $action, $subject, $context, $ip, $userAgent, null);
    }

    public static function reconstitute(
        int $id,
        ?UserId $actorId,
        Action $action,
        ?SubjectRef $subject,
        array $context,
        ?string $ip,
        ?string $userAgent,
        ?\DateTimeImmutable $createdAt,
    ): self {
        return new self($id, $actorId, $action, $subject, $context, $ip, $userAgent, $createdAt);
    }

    public function id(): ?int { return $this->id; }
    public function actorId(): ?UserId { return $this->actorId; }
    public function action(): Action { return $this->action; }
    public function subject(): ?SubjectRef { return $this->subject; }
    public function context(): array { return $this->context; }
    public function ip(): ?string { return $this->ip; }
    public function userAgent(): ?string { return $this->userAgent; }
    public function createdAt(): ?\DateTimeImmutable { return $this->createdAt; }
}
