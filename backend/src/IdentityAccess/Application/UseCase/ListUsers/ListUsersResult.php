<?php

declare(strict_types=1);

namespace IdentityAccess\Application\UseCase\ListUsers;

use IdentityAccess\Application\DTO\UserDto;

final readonly class ListUsersResult
{
    /**
     * @param  list<UserDto>  $items
     */
    public function __construct(
        public array $items,
        public int $page,
        public int $perPage,
        public int $total,
    ) {}

    public function totalPages(): int
    {
        return (int) max(1, ceil($this->total / max(1, $this->perPage)));
    }
}
