<?php

declare(strict_types=1);

namespace IdentityAccess\Application\UseCase\ListUsers;

use IdentityAccess\Application\DTO\UserDto;
use IdentityAccess\Domain\Repository\UserRepository;
use IdentityAccess\Domain\ValueObject\Role;

final readonly class ListUsersHandler
{
    public function __construct(private UserRepository $users) {}

    public function handle(ListUsersQuery $query): ListUsersResult
    {
        $page = max(1, $query->page);
        $perPage = min(100, max(1, $query->perPage));
        $role = $query->role !== null ? Role::tryFrom($query->role) : null;

        $result = $this->users->paginate(
            page: $page,
            perPage: $perPage,
            q: $query->q,
            role: $role,
            sort: $query->sort,
        );

        return new ListUsersResult(
            items: array_map(static fn ($u) => UserDto::fromDomain($u), $result['items']),
            page: $page,
            perPage: $perPage,
            total: $result['total'],
        );
    }
}
