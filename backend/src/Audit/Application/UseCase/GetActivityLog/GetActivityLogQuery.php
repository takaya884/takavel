<?php

declare(strict_types=1);

namespace Audit\Application\UseCase\GetActivityLog;

final readonly class GetActivityLogQuery
{
    public function __construct(public int $id) {}
}
