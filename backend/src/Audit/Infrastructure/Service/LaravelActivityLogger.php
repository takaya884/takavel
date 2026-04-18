<?php

declare(strict_types=1);

namespace Audit\Infrastructure\Service;

use Audit\Application\Service\ActivityLogger;
use Audit\Domain\Model\ActivityLog;
use Audit\Domain\Repository\ActivityLogRepository;
use Audit\Domain\ValueObject\Action;
use Audit\Domain\ValueObject\SubjectRef;
use IdentityAccess\Domain\ValueObject\UserId;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;

/**
 * Laravel の Auth / Request から actor・IP・UA を拾って記録する。
 * UseCase はドメインの関心事だけ handler に渡す (action, subject, context) 設計。
 */
final class LaravelActivityLogger implements ActivityLogger
{
    public function __construct(private readonly ActivityLogRepository $repo) {}

    public function log(string $action, ?SubjectRef $subject = null, array $context = []): void
    {
        try {
            $user = Auth::guard('api')->user();
            $actorId = $user?->getAuthIdentifier();

            $log = ActivityLog::record(
                actorId: $actorId !== null ? new UserId((int) $actorId) : null,
                action: new Action($action),
                subject: $subject,
                context: $context,
                ip: Request::ip(),
                userAgent: mb_substr((string) Request::userAgent(), 0, 500),
            );

            $this->repo->save($log);
        } catch (\Throwable $e) {
            // ログ記録の失敗で業務処理を止めないために、アプリログだけ残して握りつぶす
            Log::warning('ActivityLogger failed', ['error' => $e->getMessage(), 'action' => $action]);
        }
    }
}
