<?php

declare(strict_types=1);

namespace IdentityAccess\Application\UseCase\CreateUser;

final readonly class CreateUserCommand
{
    public function __construct(
        public string $name,
        public string $email,
        public string $password,
        public string $role,
    ) {}
}
