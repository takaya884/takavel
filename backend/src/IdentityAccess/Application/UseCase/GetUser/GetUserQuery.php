<?php

declare(strict_types=1);

namespace IdentityAccess\Application\UseCase\GetUser;

final readonly class GetUserQuery
{
    public function __construct(public int $id) {}
}
