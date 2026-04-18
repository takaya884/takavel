<?php

declare(strict_types=1);

namespace IdentityAccess\Application\UseCase\ListUsers;

final readonly class ListUsersQuery
{
    public function __construct(
        public int $page = 1,
        public int $perPage = 20,
        public ?string $q = null,
        public ?string $role = null,
        public string $sort = '-created_at',
    ) {}
}
