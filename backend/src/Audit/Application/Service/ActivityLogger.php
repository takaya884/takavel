<?php

declare(strict_types=1);

namespace Audit\Application\Service;

use Audit\Domain\ValueObject\SubjectRef;

/**
 * 他 UseCase が成功後に呼び出す簡易ロガーインターフェース。
 * 実装は Infrastructure 層に置き、Auth / Request から actor・IP・UA を拾う。
 */
interface ActivityLogger
{
    /**
     * @param  array<string, mixed>  $context  追加情報（title, email などの差分）
     */
    public function log(string $action, ?SubjectRef $subject = null, array $context = []): void;
}
