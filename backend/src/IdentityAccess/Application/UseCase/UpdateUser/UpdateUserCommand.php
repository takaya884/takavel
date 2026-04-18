<?php

declare(strict_types=1);

namespace IdentityAccess\Application\UseCase\UpdateUser;

final readonly class UpdateUserCommand
{
    public function __construct(
        public int $id,
        public ?string $name = null,
        public ?string $email = null,
        public ?string $password = null,
        public ?string $role = null,
    ) {}
}
