<?php

declare(strict_types=1);

namespace IdentityAccess\Application\UseCase\DeleteUser;

final readonly class DeleteUserCommand
{
    public function __construct(public int $id) {}
}
